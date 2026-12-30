<?php
declare(strict_types=1);

namespace Redakce;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class Sanitizer
{
    public static function clean(string $html): string
    {
        $config = new HtmlSanitizerConfig();
        foreach (['p', 'br', 'strong', 'em', 's', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'hr', 'code', 'pre'] as $tag) {
            $config = $config->allowElement($tag);
        }
        $config = $config
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener')
            ->withMaxInputLength(500000);

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    public static function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
