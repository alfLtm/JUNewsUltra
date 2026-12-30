<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function cz_date(?string $value, bool $time = false): string
{
    return $value ? date($time ? 'j. n. Y H:i' : 'j. n. Y', strtotime($value)) : '';
}

/** Value of <input type="datetime-local"> to database format; null when empty or invalid. */
function parse_local(mixed $value): ?string
{
    $value = is_string($value) ? trim($value) : '';
    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $value);

    return $date && $date->format('Y-m-d\TH:i') === $value ? $date->format('Y-m-d H:i:s') : null;
}

function local_value(?string $value): string
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}

/** A request field as a string; arrays and missing values become ''. */
function input(string $name, array $source = null): string
{
    $value = ($source ?? $_POST)[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

function slugify(string $text): string
{
    $map = ['á'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ň'=>'n','ó'=>'o','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ý'=>'y','ž'=>'z','ľ'=>'l','ĺ'=>'l','ô'=>'o','ä'=>'a','ö'=>'o','ü'=>'u'];
    $text = strtr(mb_strtolower($text), $map);
    $text = trim(preg_replace('/[^a-z0-9]+/', '-', $text), '-');

    return trim(substr($text, 0, 80), '-') ?: 'polozka';
}

/** Inline SVG icon from the generated Tabler subset. */
function icon(string $name): string
{
    static $icons;
    $icons ??= require dirname(__DIR__) . '/templates/admin/icons.php';

    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
}

/** "před 5 min", "dnes 14:05", "včera 9:30", otherwise a date. */
function ago(?string $value): string
{
    if (!$value) {
        return '';
    }
    $time = strtotime($value);
    $diff = time() - $time;
    if ($diff >= 0 && $diff < 60) {
        return 'právě teď';
    }
    if ($diff >= 0 && $diff < 3600) {
        return 'před ' . intdiv($diff, 60) . ' min';
    }
    foreach (['today' => 'dnes', 'yesterday' => 'včera', 'tomorrow' => 'zítra'] as $day => $label) {
        if (date('Y-m-d', $time) === date('Y-m-d', strtotime($day))) {
            return $label . ' ' . date('G:i', $time);
        }
    }

    return date('j. n. Y', $time);
}

function plural(int $n, string $one, string $few, string $many): string
{
    return $n . ' ' . ($n === 1 ? $one : ($n >= 2 && $n <= 4 ? $few : $many));
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [''];

    return mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
}

/** Label and colour of a content item's state as an editor understands it. */
function state_badge(array $item): string
{
    [$label, $class] = match ($item['status']) {
        'review' => ['Ke schválení', 'warn'],
        'rejected' => ['Vráceno', 'danger'],
        'archived' => ['Archiv', ''],
        'published' => match (true) {
            $item['publish_at'] > now() => ['Naplánováno', 'info'],
            $item['unpublish_at'] && $item['unpublish_at'] <= now() => [$item['type'] === 'notice' ? 'Sejmuto' : 'Staženo', ''],
            default => [$item['type'] === 'notice' ? 'Vyvěšeno' : 'Publikováno', 'ok'],
        },
        default => ['Koncept', ''],
    };

    return '<span class="badge ' . $class . '">' . $label . '</span>';
}
