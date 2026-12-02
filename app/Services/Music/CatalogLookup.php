<?php

namespace App\Services\Music;

use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistExternalIdentifier;
use App\Models\ExternalIdentifier;
use App\Models\Track;
use App\Models\TrackExternalIdentifier;

/**
 * Anota resultados externos com o link local (se o item já existe no catálogo compartilhado)
 * ou com o link de "resolução" (que importa o item na primeira visita).
 */
class CatalogLookup
{
    public function annotate(array $items, string $kind): array
    {
        if (! $items) return [];
        $local = match ($kind) {
            'album' => $this->albumLinks($items),
            'artist' => $this->artistLinks($items),
            'track' => $this->trackLinks($items),
        };
        return array_map(function ($item) use ($local, $kind) {
            $key = $item['source'].':'.$item['id'];
            $item['local_url'] = $item['local_url'] ?? ($local[$key] ?? null);
            $item['url_local_or_resolve'] = $item['local_url'] ?: route('catalog.resolve', [$item['source'], $kind, $item['id']]);
            return $item;
        }, $items);
    }

    private function pairs(array $items): array
    {
        $pairs = [];
        foreach ($items as $item) {
            foreach ($item['alt'] ?? [$item['source'] => $item['id']] as $source => $id) $pairs[] = [$source, (string) $id, $item['source'].':'.$item['id']];
        }
        return $pairs;
    }

    private function albumLinks(array $items): array
    {
        $out = [];
        $ids = collect($this->pairs($items));
        $rows = ExternalIdentifier::whereIn('external_id', $ids->pluck(1)->all())->with('album:id,slug')->get();
        foreach ($ids as [$source, $id, $owner]) {
            $hit = $rows->first(fn ($r) => $r->source === $source && $r->external_id === $id);
            if ($hit?->album) $out[$owner] = route('albums.show', $hit->album->slug);
        }
        // Mesmo lançamento vindo de outra fonte: casa pela chave de deduplicação.
        $keys = collect($items)->reject(fn ($i) => isset($out[$i['source'].':'.$i['id']]))
            ->mapWithKeys(fn ($i) => [$i['source'].':'.$i['id'] => MusicManager::itemKey($i)]);
        if ($keys->isNotEmpty()) {
            $albums = Album::whereIn('dedupe_key', $keys->values()->all())->get(['slug', 'dedupe_key', 'release_year'])->groupBy('dedupe_key');
            foreach ($items as $item) {
                $owner = $item['source'].':'.$item['id'];
                $found = $albums[$keys[$owner] ?? ''] ?? null;
                $match = $found?->first(fn ($a) => ! $item['year'] || ! $a->release_year || abs($a->release_year - $item['year']) <= 1);
                if ($match) $out[$owner] = route('albums.show', $match->slug);
            }
        }
        return $out;
    }

    private function artistLinks(array $items): array
    {
        $out = [];
        $ids = collect($this->pairs($items));
        $rows = ArtistExternalIdentifier::whereIn('external_id', $ids->pluck(1)->all())->with('artist:id,slug')->get();
        foreach ($ids as [$source, $id, $owner]) {
            $hit = $rows->first(fn ($r) => $r->source === $source && $r->external_id === $id);
            if ($hit?->artist) $out[$owner] = route('artists.show', $hit->artist->slug);
        }
        return $out;
    }

    private function trackLinks(array $items): array
    {
        $out = [];
        $ids = collect($this->pairs($items));
        $rows = TrackExternalIdentifier::whereIn('external_id', $ids->pluck(1)->all())->with('track:id,slug')->get();
        foreach ($ids as [$source, $id, $owner]) {
            $hit = $rows->first(fn ($r) => $r->source === $source && $r->external_id === $id);
            if ($hit?->track) $out[$owner] = route('tracks.show', $hit->track->slug);
        }
        return $out;
    }
}
