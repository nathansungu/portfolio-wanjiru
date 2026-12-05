<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Cleans author-supplied rich text before it is stored and later rendered as
 * raw HTML. Allowlist only: anything not listed (scripts, styles, event
 * handler attributes, images, iframes, javascript: links...) is removed.
 */
class HtmlSanitizer
{
    private const ALLOWED = 'p,br,h2,h3,strong,b,em,i,u,ul,ol,li,blockquote,hr,a[href]';

    private ?HTMLPurifier $purifier = null;

    public function clean(string $html): string
    {
        return trim($this->purifier()->purify($html));
    }

    private function purifier(): HTMLPurifier
    {
        if ($this->purifier) {
            return $this->purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.Allowed', self::ALLOWED);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('HTML.Nofollow', true);
        $config->set('HTML.TargetBlank', true);
        $config->set('AutoFormat.RemoveEmpty', true);
        // No on-disk definition cache: keeps deployment simple and the cost is negligible here.
        $config->set('Cache.DefinitionImpl', null);

        return $this->purifier = new HTMLPurifier($config);
    }
}
