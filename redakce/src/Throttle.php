<?php
declare(strict_types=1);

namespace Redakce;

final class Throttle
{
    public static function count(Db $db, string $key, int $window): int
    {
        return (int) $db->value('SELECT COUNT(*) FROM throttle WHERE bucket = ? AND at > ?', [$key, time() - $window]);
    }

    public static function hit(Db $db, string $key): void
    {
        $db->run('DELETE FROM throttle WHERE at < ?', [time() - 86400]);
        $db->insert('throttle', ['bucket' => $key, 'at' => time()]);
    }
}
