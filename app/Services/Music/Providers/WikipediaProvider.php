<?php

namespace App\Services\Music\Providers;

use Illuminate\Support\Facades\Cache;

/** Wikipedia (REST summary). Texto sob CC BY-SA: sempre exibimos a fonte/link. Apenas biografias de artistas. */
class WikipediaProvider extends Provider
{
    public function name(): string { return 'wikipedia'; }

    private const MUSIC_HINT = '/\b(cantor|cantora|singer|banda|band|rapper|rapper|m[uú]sico|musician|duo|dupla|compositor|songwriter|dj|grupo musical|musical group|vocalist|produtor musical|record producer|trio|orquestra|pianista|guitarrista)\b/iu';

    /** @return array{bio:string,image:?string,url:string,lang:string}|null */
    public function artistSummary(string $name): ?array
    {
        return Cache::remember('music:wiki:'.sha1(mb_strtolower($name)), config('music.ttl.artist_bio'), function () use ($name) {
            foreach (['pt', 'en'] as $lang) {
                $title = rawurlencode(str_replace(' ', '_', $name));
                try {
                    $json = $this->getJson("https://{$lang}.wikipedia.org/api/rest_v1/page/summary/{$title}", ['redirect' => 'true']);
                } catch (\App\Services\Music\ProviderUnavailable) {
                    return null;
                }
                if (! $json || ($json['type'] ?? '') !== 'standard') continue;
                $probe = ($json['description'] ?? '').' '.mb_substr($json['extract'] ?? '', 0, 300);
                if (! preg_match(self::MUSIC_HINT, $probe)) continue; // evita homônimos que não são músicos
                return [
                    'bio' => trim($json['extract'] ?? ''),
                    'image' => $json['thumbnail']['source'] ?? null,
                    'url' => $json['content_urls']['desktop']['page'] ?? "https://{$lang}.wikipedia.org/wiki/{$title}",
                    'lang' => $lang,
                ];
            }
            return null;
        });
    }
}
