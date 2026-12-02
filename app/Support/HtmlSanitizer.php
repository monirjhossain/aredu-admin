<?php

namespace App\Support;

/**
 * Cleans admin-authored (TinyMCE) HTML before it is sent to the public site,
 * which renders it with v-html. Removes scripts, event handlers and
 * javascript: URLs while keeping normal formatting.
 */
class HtmlSanitizer
{
    private static $purifier;

    public static function clean($html)
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        // Fail closed: if the library is missing, send plain escaped text.
        if (!class_exists(\HTMLPurifier::class)) {
            return nl2br(e(strip_tags($html)));
        }

        return self::purifier()->purify($html);
    }

    private static function purifier()
    {
        if (self::$purifier === null) {
            $config = \HTMLPurifier_Config::createDefault();
            // No on-disk cache needed; API responses are cached separately.
            $config->set('Cache.DefinitionImpl', null);
            $config->set('Core.Encoding', 'UTF-8');
            $config->set(
                'HTML.Allowed',
                'p,br,strong,b,em,i,u,s,sub,sup,ul,ol,li,h1,h2,h3,h4,h5,h6,blockquote,hr,pre,code,span,div,'
                . 'a[href|title|target],img[src|alt|title|width|height],'
                . 'table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan],*[style]'
            );
            $config->set('CSS.AllowedProperties', [
                'text-align', 'color', 'background-color', 'font-weight', 'font-style',
                'text-decoration', 'font-size', 'margin', 'margin-left', 'padding-left',
            ]);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('HTML.TargetBlank', true);
            $config->set('HTML.TargetNoopener', true);
            self::$purifier = new \HTMLPurifier($config);
        }

        return self::$purifier;
    }
}
