<?php

namespace App\Support\Music;

/** Ajusta o tamanho de capas servidas pelos CDNs das fontes (nunca inventa imagens). */
class Images
{
    public static function cover(?string $url, int $size = 300): ?string
    {
        if (! $url) return null;
        if (str_contains($url, 'dzcdn.net')) {
            $px = $size <= 120 ? 120 : ($size <= 250 ? 250 : ($size <= 500 ? 500 : 1000));
            return preg_replace('#/\d+x\d+-000000-80-0-0\.jpg#', "/{$px}x{$px}-000000-80-0-0.jpg", $url);
        }
        if (str_contains($url, 'mzstatic.com')) {
            $px = $size <= 300 ? 300 : ($size <= 600 ? 600 : 1000);
            return preg_replace('#/\d+x\d+bb\.(jpg|png)$#', "/{$px}x{$px}bb.$1", $url);
        }
        if (str_contains($url, 'coverartarchive.org') && preg_match('#/front(-\d+)?$#', $url)) {
            $px = $size <= 250 ? 250 : ($size <= 500 ? 500 : 1200);
            return preg_replace('#/front(-\d+)?$#', "/front-{$px}", $url);
        }
        return $url;
    }
}
