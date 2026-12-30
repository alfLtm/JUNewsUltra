<?php
declare(strict_types=1);

namespace Redakce;

/** Uploads live outside the web root and are served through PHP, so drafts stay private. */
final class Media
{
    private const TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.oasis.opendocument.text' => 'odt',
    ];

    public const MAX_BYTES = 15 * 1024 * 1024;

    public function __construct(private readonly Db $db, private readonly string $dir)
    {
    }

    public function path(array $media): string
    {
        return $this->dir . '/' . basename($media['filename']);
    }

    public function store(array $file, string $alt, ?int $userId, bool $imagesOnly = false): int
    {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new HttpError(422, 'Soubor se nepodařilo nahrát (možná je příliš velký).');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new HttpError(422, 'Soubor je větší než 15 MB.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = self::TYPES[$mime] ?? null;
        $isImage = str_starts_with($mime, 'image/');
        if ($ext === null || ($imagesOnly && !$isImage)) {
            throw new HttpError(422, 'Tento typ souboru není povolen.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = $this->dir . '/' . $name;
        if ($isImage) {
            $this->reencode($file['tmp_name'], $target, $mime);
        } elseif (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new HttpError(500, 'Soubor se nepodařilo uložit.');
        }
        clearstatcache();

        return $this->db->insert('media', [
            'filename' => $name,
            'original' => mb_substr(basename($file['name']), 0, 200),
            'mime' => $mime,
            'size' => filesize($target),
            'sha256' => hash_file('sha256', $target),
            'alt' => mb_substr(trim($alt), 0, 300),
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }

    /** Re-encoding strips EXIF (GPS position etc.) and anything hidden in the file; large photos are downscaled. */
    private function reencode(string $source, string $target, string $mime): void
    {
        $size = getimagesize($source);
        if (!$size || $size[0] * $size[1] > 40_000_000) {
            throw new HttpError(422, 'Obrázek má neplatné nebo příliš velké rozměry.');
        }
        ini_set('memory_limit', '384M');
        $image = imagecreatefromstring((string) file_get_contents($source));
        if (!$image) {
            throw new HttpError(422, 'Obrázek je poškozený.');
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($source)['Orientation'] ?? 0] ?? 0;
            $image = $angle ? imagerotate($image, $angle, 0) : $image;
        }
        if (imagesx($image) > 1920) {
            $image = imagescale($image, 1920);
        }
        imagesavealpha($image, true);
        match ($mime) {
            'image/png' => imagepng($image, $target, 6),
            'image/webp' => imagewebp($image, $target, 85),
            default => imagejpeg($image, $target, 85),
        };
    }
}
