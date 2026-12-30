<?php
declare(strict_types=1);

namespace Redakce;

final class Auth
{
    public const ROLES = [
        'admin'    => 'Správce',
        'chief'    => 'Šéfredaktor',
        'editor'   => 'Redaktor',
        'clerk'    => 'Úřední deska',
        'resolver' => 'Řešitel hlášení',
    ];

    private const PERMISSIONS = [
        'admin'    => ['*'],
        'chief'    => ['news', 'page', 'event', 'notice', 'publish', 'edit.any', 'media', 'categories', 'menu', 'alerts', 'reports', 'audit'],
        'editor'   => ['news', 'event', 'media'],
        'clerk'    => ['notice', 'publish.notice', 'media'],
        'resolver' => ['reports'],
    ];

    private ?array $user = null;

    public function __construct(private readonly Db $db)
    {
        if (isset($_SESSION['uid'])) {
            $user = $db->one('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
            if ($user && (int) $user['session_version'] === ($_SESSION['sv'] ?? 0)) {
                $this->user = $user;
            }
        }
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function id(): int
    {
        return (int) ($this->user['id'] ?? 0);
    }

    public function can(string $permission): bool
    {
        $granted = self::PERMISSIONS[$this->user['role'] ?? ''] ?? [];

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    public function canPublish(string $type): bool
    {
        return $this->can($type) && ($this->can('publish') || $this->can('publish.' . $type));
    }

    /** Authors edit their own unpublished work; notices are shared by the whole notice office. */
    public function canEdit(array $item): bool
    {
        if (!$this->can($item['type'])) {
            return false;
        }
        if ($this->can('edit.any') || $item['type'] === 'notice') {
            return true;
        }

        return (int) $item['author_id'] === $this->id() && in_array($item['status'], ['draft', 'rejected'], true);
    }

    public function require(string $permission): void
    {
        if (!$this->can($permission)) {
            throw new HttpError(403, 'K této akci nemáte oprávnění.');
        }
    }

    /** @return 'ok'|'totp'|'fail'|'blocked' */
    public function attempt(string $email, string $password, string $code, string $ip): string
    {
        $keys = ['login:' . mb_substr(mb_strtolower($email), 0, 190), 'login-ip:' . $ip];
        if (Throttle::count($this->db, $keys[0], 900) >= 5 || Throttle::count($this->db, $keys[1], 900) >= 20) {
            return 'blocked';
        }
        $fail = function () use ($keys): string {
            foreach ($keys as $key) {
                Throttle::hit($this->db, $key);
            }

            return 'fail';
        };

        $user = $this->db->one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        // Unknown accounts still pay for one bcrypt run so timing does not reveal them.
        if (!$user) {
            password_hash($password, PASSWORD_DEFAULT);

            return $fail();
        }
        if (!password_verify($password, $user['password'])) {
            return $fail();
        }

        if ($user['totp_secret']) {
            if ($code === '') {
                return 'totp';
            }
            $step = Totp::verify($user['totp_secret'], $code, (int) $user['totp_last']);
            if ($step === null) {
                return $fail();
            }
            $this->db->update('users', (int) $user['id'], ['totp_last' => $step]);
        }

        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $user['id'], 'sv' => (int) $user['session_version']];
        $this->user = $user;

        return 'ok';
    }
}
