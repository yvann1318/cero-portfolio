<?php

declare(strict_types=1);

namespace App\Security;

use HTMLPurifier;
use HTMLPurifier_Config;

final class HtmlSanitizer
{
    private HTMLPurifier $purifier;

    public function __construct()
    {
        $cacheDir = __DIR__ . '/../../var/cache/htmlpurifier';
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0775, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'h2,h3,p,br,strong,b,em,i,a[href],ul,ol,li');
        $config->set('Cache.SerializerPath', $cacheDir);

        $this->purifier = new HTMLPurifier($config);
    }

    public function sanitize(string $html): string
    {
        return $this->purifier->purify($html);
    }
}
