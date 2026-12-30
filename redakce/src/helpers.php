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
