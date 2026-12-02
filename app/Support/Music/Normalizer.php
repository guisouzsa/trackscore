<?php

namespace App\Support\Music;

use Illuminate\Support\Str;

/**
 * Normalização de títulos/artistas e chave de deduplicação de lançamentos.
 * Edições diferentes (deluxe, remaster, ao vivo...) NÃO são fundidas: a edição entra na chave.
 */
class Normalizer
{
    /** marcador => tag canônica da edição ('' = ignorar o marcador) */
    private const MARKERS = [
        'super deluxe' => 'deluxe', 'deluxe' => 'deluxe', 'expanded' => 'expanded', 'remaster' => 'remaster',
        'remasterizado' => 'remaster', 'remastered' => 'remaster', 'anniversary' => 'anniversary',
        'aniversario' => 'anniversary', 'bonus' => 'bonus', 'special edition' => 'special',
        'collector' => 'collector', 'acoustic' => 'acoustic', 'acustico' => 'acoustic',
        'instrumental' => 'instrumental', 'mono' => 'mono', 'stereo' => 'stereo', 'platinum' => 'platinum',
        'tour edition' => 'tour', 'complete' => 'complete', 'live' => 'live', 'ao vivo' => 'live',
        'en vivo' => 'live', 'sessions' => 'sessions', 'extended' => 'extended',
        'international' => 'international', 'explicit' => '', 'clean' => 'clean',
    ];

    public static function plain(string $value): string
    {
        $value = Str::lower(Str::ascii($value));
        $value = str_replace('&', ' and ', $value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        return trim(preg_replace('/\s+/', ' ', $value));
    }

    /** @return array{0:bool,1:array<int,string>} [é marcador de edição?, tags] */
    private static function inspect(string $text): array
    {
        $plain = self::plain($text);
        $tags = [];
        $hit = (bool) preg_match('/\b(version|edition|edicao|versao)\b/', $plain);
        foreach (self::MARKERS as $marker => $tag) {
            if (preg_match('/(^| )'.preg_quote($marker, '/').'( |$)/', $plain)) {
                $hit = true;
                if ($tag !== '') $tags[] = $tag;
            }
        }
        return [$hit, $tags];
    }

    /**
     * Separa título-base, edição e tipo sugerido pelo título (ex.: "Nome - Single", "(Deluxe Version)").
     *
     * @return array{base:string, edition:string, type:?string}
     */
    public static function split(string $title): array
    {
        $type = null;
        $base = trim($title);

        if (preg_match('/\s+-\s+(single|ep)$/iu', $base, $m)) {
            $type = Str::lower($m[1]);
            $base = trim(preg_replace('/\s+-\s+(single|ep)$/iu', '', $base));
        }

        $editions = [];
        $strip = function (string $text) use (&$editions): bool {
            [$hit, $tags] = self::inspect($text);
            if ($hit) $editions = array_merge($editions, $tags);
            return $hit;
        };

        $base = preg_replace_callback('/\s*[\(\[]([^\)\]]*)[\)\]]/u', fn ($m) => $strip($m[1]) ? '' : $m[0], $base);
        $base = preg_replace_callback('/\s+-\s+([^-]+)$/u', fn ($m) => $strip($m[1]) ? '' : $m[0], $base);

        $editions = array_values(array_unique($editions));
        sort($editions);

        return ['base' => trim($base) ?: trim($title), 'edition' => implode('|', $editions), 'type' => $type];
    }

    /** Tipo canônico: album, ep, single, compilation, live, soundtrack, mixtape, remix, other. */
    public static function releaseType(?string $raw, string $title = ''): string
    {
        $raw = Str::lower(trim((string) $raw));
        $map = [
            'album' => 'album', 'studio album' => 'album', 'lp' => 'album', 'ep' => 'ep', 'single' => 'single',
            'compile' => 'compilation', 'compilation' => 'compilation', 'live' => 'live',
            'soundtrack' => 'soundtrack', 'mixtape' => 'mixtape', 'mixtape/street' => 'mixtape',
            'remix' => 'remix', 'other' => 'other', 'broadcast' => 'other',
        ];
        $type = $map[$raw] ?? ($raw === '' ? 'album' : 'other');
        $split = self::split($title);
        if ($split['type'] && in_array($type, ['album', 'other'], true)) $type = $split['type'];
        if ($type === 'album' && str_contains('|'.$split['edition'].'|', '|live|')) $type = 'live';
        return $type;
    }

    public static function albumKey(string $title, string $artist, ?string $type = null): string
    {
        $split = self::split($title);
        return implode('~', [self::plain($split['base']), self::plain($artist), self::releaseType($type, $title), $split['edition']]);
    }

    public static function artistSlug(string $name): string
    {
        return Str::slug($name) ?: 'artista';
    }

    public static function year(?string $date): ?int
    {
        return $date && preg_match('/^(\d{4})/', $date, $m) ? (int) $m[1] : null;
    }

    public static function duration(?int $ms): ?string
    {
        if (! $ms) return null;
        $s = intdiv($ms, 1000);
        return $s >= 3600 ? sprintf('%d h %02d min', intdiv($s, 3600), intdiv($s % 3600, 60)) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }

    public static function typeLabel(?string $type): string
    {
        return [
            'album' => 'Álbum', 'ep' => 'EP', 'single' => 'Single', 'compilation' => 'Coletânea', 'live' => 'Ao vivo',
            'soundtrack' => 'Trilha sonora', 'mixtape' => 'Mixtape', 'remix' => 'Remixes', 'other' => 'Outro',
        ][$type ?? 'album'] ?? 'Álbum';
    }
}
