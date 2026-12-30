<?php
declare(strict_types=1);

namespace Redakce;

/** News, pages, events and official notices share one workflow. */
final class Content
{
    public const TYPES = [
        'news'   => ['label' => 'Aktuality', 'one' => 'aktualitu', 'path' => 'aktuality'],
        'page'   => ['label' => 'Stránky', 'one' => 'stránku', 'path' => 'stranka'],
        'event'  => ['label' => 'Akce', 'one' => 'akci', 'path' => 'akce'],
        'notice' => ['label' => 'Úřední deska', 'one' => 'vyvěšení', 'path' => 'uredni-deska'],
    ];

    public const STATUSES = [
        'draft' => 'Koncept', 'review' => 'Ke schválení', 'rejected' => 'Vráceno', 'published' => 'Publikováno', 'archived' => 'Archiv',
    ];

    public const LOCK_SECONDS = 120;

    /** SQL condition for publicly visible items (alias c); takes the current time twice. */
    public const VISIBLE = "c.status = 'published' AND c.publish_at <= ? AND (c.unpublish_at IS NULL OR c.unpublish_at > ?)";

    public function __construct(private readonly Db $db)
    {
    }

    public function find(int $id, bool $forUpdate = false): array
    {
        $row = $this->db->one('SELECT * FROM content WHERE id = ?' . ($forUpdate ? ' FOR UPDATE' : ''), [$id])
            ?? throw new HttpError(404, 'Položka neexistuje.');
        $row['meta'] = json_decode($row['meta'], true) ?: [];

        return $row;
    }

    public function attachments(int $id): array
    {
        return $this->db->all('SELECT m.* FROM attachments a JOIN media m ON m.id = a.media_id WHERE a.content_id = ? ORDER BY m.id', [$id]);
    }

    /** Once a notice has been posted on the board, its wording must not change. */
    public static function isSealed(array $item): bool
    {
        return $item['type'] === 'notice' && $item['posted_at'] !== null && $item['posted_at'] <= now();
    }

    public function save(?int $id, string $type, array $data, int $userId): int
    {
        return $this->db->transaction(function () use ($id, $type, $data, $userId) {
            $current = $id ? $this->find($id, true) : null;
            if ($current && (int) $data['version'] !== (int) $current['version']) {
                throw new HttpError(409, 'Položku mezitím uložil někdo jiný. Otevřete ji znovu a změny přeneste.');
            }
            if ($current && self::isSealed($current)) {
                throw new HttpError(422, 'Vyvěšený dokument už nelze měnit. Stáhněte ho a vyvěste opravu.');
            }

            $body = Sanitizer::clean($data['body']);
            $row = [
                'title' => mb_substr(trim($data['title']), 0, 200),
                'perex' => mb_substr(trim($data['perex']), 0, 600),
                'body' => $body,
                'plain' => Sanitizer::text($body) . ' ' . implode(' ', $data['meta']),
                'category_id' => $data['category_id'] ?: null,
                'image_id' => $data['image_id'] ?: null,
                'pinned' => (int) !empty($data['pinned']),
                'publish_at' => $data['publish_at'],
                'unpublish_at' => $data['unpublish_at'],
                'meta' => json_encode((object) $data['meta'], JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            if ($row['title'] === '') {
                throw new HttpError(422, 'Vyplňte nadpis.');
            }
            if ($row['publish_at'] && $row['unpublish_at'] && $row['unpublish_at'] <= $row['publish_at']) {
                throw new HttpError(422, 'Datum stažení musí být po datu zveřejnění.');
            }

            if ($current && $current['status'] === 'published') {
                // Clearing the date must not silently hide something that is already published or scheduled.
                $row['publish_at'] = $row['publish_at'] ?: $current['publish_at'];
                if ($type === 'notice') {
                    // A scheduled notice can be moved, but never backdated.
                    $row['publish_at'] = max($row['publish_at'], now());
                    $row['posted_at'] = $row['publish_at'];
                }
            }

            if ($current) {
                $this->snapshot($current, $userId);
                $row['version'] = $current['version'] + 1;
                $this->db->update('content', $id, $row);

                return $id;
            }
            $slug = $base = slugify($row['title']);
            for ($i = 2; $this->db->value('SELECT 1 FROM content WHERE type = ? AND slug = ?', [$type, $slug]); $i++) {
                $slug = "$base-$i";
            }

            return $this->db->insert('content', $row + ['type' => $type, 'slug' => $slug, 'author_id' => $userId, 'created_at' => now()]);
        });
    }

    public function transition(int $id, string $to, Auth $auth): void
    {
        $this->db->transaction(function () use ($id, $to, $auth) {
            $item = $this->find($id, true);
            $publisher = $auth->canPublish($item['type']);
            $from = $item['status'];
            $allowed = match ($to) {
                'review' => in_array($from, ['draft', 'rejected'], true) && $auth->canEdit($item),
                'rejected' => $publisher && $from === 'review',
                'published' => $publisher && $from !== 'published' && !self::isSealed($item),
                'draft' => $from !== 'draft' && !self::isSealed($item)
                    && ($publisher || ($from === 'review' && (int) $item['author_id'] === $auth->id())),
                'archived' => $publisher && $from !== 'archived',
                default => false,
            };
            if (!$allowed) {
                throw new HttpError(422, 'Tuto změnu stavu nelze provést.');
            }
            $row = ['status' => $to, 'updated_at' => now(), 'version' => $item['version'] + 1];
            if ($to === 'published') {
                $row['publish_at'] = $item['publish_at'] ?: now();
                if ($item['type'] === 'notice') {
                    // Posting cannot be backdated: the legal period starts when the document really appears.
                    $row['publish_at'] = max($row['publish_at'], now());
                    $row['posted_at'] = $row['publish_at'];
                }
                if ($item['unpublish_at'] && $item['unpublish_at'] <= $row['publish_at']) {
                    throw new HttpError(422, 'Datum stažení už uplynulo, upravte ho.');
                }
            }
            if ($to === 'archived' && self::isSealed($item) && (!$item['unpublish_at'] || $item['unpublish_at'] > now())) {
                $row['unpublish_at'] = now();
            }
            // Anything cancelled before its posting time was never on the board and must not appear in the archive.
            if ($to === 'draft' || $to === 'rejected' || ($to === 'archived' && !self::isSealed($item))) {
                $row['posted_at'] = null;
            }
            $this->db->update('content', $id, $row);
        });
    }

    public function restore(int $id, int $revisionId, int $userId): void
    {
        $item = $this->find($id);
        $revision = $this->db->one('SELECT * FROM revisions WHERE id = ? AND content_id = ?', [$revisionId, $id])
            ?? throw new HttpError(404, 'Verze neexistuje.');
        $old = json_decode($revision['data'], true);
        // Only the wording is restored; publication dates and status stay as they are now.
        $this->save($id, $item['type'], array_merge($item, ['title' => $old['title'], 'perex' => $old['perex'], 'body' => $old['body']]), $userId);
    }

    public function delete(int $id): void
    {
        $item = $this->find($id);
        // A notice that has been posted stays in the archive even if someone archives it first.
        if (self::isSealed($item)) {
            throw new HttpError(422, 'Vyvěšené dokumenty se nemažou, zůstávají v archivu.');
        }
        $this->db->run('DELETE FROM content WHERE id = ?', [$id]);
    }

    /** Returns the name of the user who holds the editing lock, or null after taking it. */
    public function lock(int $id, int $userId): ?string
    {
        $this->db->run(
            'UPDATE content SET locked_by = ?, locked_at = ? WHERE id = ? AND (locked_by IS NULL OR locked_by = ? OR locked_at <= ?)',
            [$userId, time(), $id, $userId, time() - self::LOCK_SECONDS]
        );
        $holder = $this->db->one('SELECT u.id, u.name FROM content c JOIN users u ON u.id = c.locked_by WHERE c.id = ?', [$id]);

        return $holder && (int) $holder['id'] !== $userId ? $holder['name'] : null;
    }

    public function search(string $query, int $limit = 30): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', $query, $m);
        // InnoDB does not index words shorter than three characters.
        $words = array_slice(array_values(array_filter($m[0], static fn ($w) => mb_strlen($w) >= 3)), 0, 8);
        if (!$words) {
            return [];
        }
        // Prefix match on a shortened stem copes with Czech inflection reasonably well
        // (two letters off longer words also handles the dropped vowel in "pozemek" / "pozemku").
        $stem = static fn (string $w) => mb_substr($w, 0, mb_strlen($w) - (mb_strlen($w) >= 6 ? 2 : (mb_strlen($w) === 5 ? 1 : 0)));
        $boolean = implode(' ', array_map(static fn ($w) => '+' . $stem($w) . '*', $words));
        $match = 'MATCH (c.title, c.perex, c.plain) AGAINST (? IN BOOLEAN MODE)';

        return $this->db->all(
            "SELECT c.*, $match AS score FROM content c WHERE $match AND "
            . "c.status IN ('published', 'archived') AND c.publish_at <= ? AND "
            // Notices stay searchable in the archive after they are taken down.
            . "((c.type = 'notice' AND c.posted_at IS NOT NULL) OR (c.status = 'published' AND (c.unpublish_at IS NULL OR c.unpublish_at > ?))) "
            . 'ORDER BY score DESC, c.publish_at DESC LIMIT ?',
            [$boolean, $boolean, now(), now(), $limit]
        );
    }

    private function snapshot(array $item, int $userId): void
    {
        $this->db->insert('revisions', [
            'content_id' => $item['id'], 'version' => $item['version'],
            'data' => json_encode(array_intersect_key($item, array_flip(['title', 'perex', 'body'])), JSON_UNESCAPED_UNICODE),
            'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
