@extends('layouts.app')
@section('title', $artist->name)
@section('content')
@php $labels = ['album' => 'Álbuns', 'ep' => 'EPs', 'single' => 'Singles', 'other' => 'Ao vivo, coletâneas e outros']; @endphp
<div class="container">
    <header class="detail-head artist-head">
        <x-cover :src="$artist->image_url" :alt="$artist->name" :label="$artist->name" :size="500" :round="true" :eager="true" />
        <div>
            <p class="eyebrow">Artista</p>
            <h1>{{ $artist->name }}</h1>
            @if($artist->genres)<div class="chips">@foreach($artist->genres as $g)<span class="tag">{{ $g }}</span>@endforeach</div>@endif
            <div class="meta-line">
                @if($artist->country)<span>{{ $artist->country }}</span>@endif
                @if($reviewCount)<span>{{ $reviewCount }} avaliações no TrackScore @if($average)· média {{ number_format($average, 1, ',', '') }}@endif</span>@endif
            </div>
            <div class="actions-row">
                @auth
                    <form method="POST" action="{{ route('favorites.artist', $artist) }}" class="inline-form">@csrf
                        <button class="btn btn-ghost {{ $isFavorite ? 'is-active' : '' }}" type="submit" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"><x-icon name="heart" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" /> {{ $isFavorite ? 'Artista favorito' : 'Favoritar artista' }}</button></form>
                @endauth
                <button class="btn btn-ghost" type="button" data-share="{{ route('artists.show', $artist->slug) }}"><x-icon name="share" /> Compartilhar</button>
                @foreach($artist->externalIdentifiers as $e)@if($e->url)<a class="btn btn-ghost" href="{{ $e->url }}" target="_blank" rel="noopener noreferrer">{{ ucfirst($e->source) }} <x-icon name="external" width="14" height="14" /></a>@endif @endforeach
            </div>
        </div>
    </header>

    @if($artist->bio)
        <section class="panel" style="max-width:80ch"><h3>Sobre</h3><p class="text-2" style="white-space:pre-line">{{ $artist->bio }}</p>
            @if($artist->bio_source)<p class="hint" style="margin-top:12px">Texto da <a class="link" href="{{ $artist->bio_source }}" target="_blank" rel="noopener noreferrer">Wikipédia</a> (CC BY-SA).</p>@endif</section>
    @endif

    @if($unavailable)
        <div class="alert" role="alert" style="margin-top:var(--s-5)"><x-icon name="alert" /><span>A discografia completa não pôde ser carregada agora (fonte indisponível). Mostrando o que já está no catálogo.</span></div>
    @endif

    @if(count($topTracks))
        <x-section title="Músicas populares">
            <div class="panel-flat" style="padding:var(--s-2)">
                @foreach(array_slice($topTracks, 0, 6) as $i => $t)
                    <a class="media-row" href="{{ $t['url_local_or_resolve'] }}"><span class="muted" style="width:22px;text-align:right">{{ $i + 1 }}</span><x-cover :src="$t['cover'] ?? null" :alt="$t['title']" :size="120" />
                        <div class="grow"><div class="t">{{ $t['title'] }}</div><div class="s">{{ $t['album'] ?? '' }}</div></div><div class="end">{{ \App\Support\Music\Normalizer::duration($t['duration_ms'] ?? null) }}</div></a>
                @endforeach
            </div>
        </x-section>
    @endif

    @foreach($groups as $type => $items)
        @if(count($items))
            <x-section :title="$labels[$type]" :sub="count($items).' lançamentos'">
                <div class="grid-covers">@foreach($items as $item)<x-item-card :item="$item" />@endforeach</div>
            </x-section>
        @endif
    @endforeach

    @if($extra->isNotEmpty())
        <x-section :title="array_sum(array_map('count', $groups)) ? 'Também no catálogo' : 'No catálogo do TrackScore'">
            <div class="grid-covers">@foreach($extra as $a)<x-album-card :album="$a" />@endforeach</div>
        </x-section>
    @endif

    @if(! array_sum(array_map('count', $groups)) && $extra->isEmpty() && ! $unavailable)
        <x-section title="Discografia"><x-empty icon="disc" title="Sem lançamentos disponíveis" text="As fontes não listaram lançamentos para este artista." /></x-section>
    @endif

    @if($lists->isNotEmpty())
        <x-section title="Listas com este artista"><div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $l)<x-list-card :list="$l" />@endforeach</div></x-section>
    @endif
</div>
@endsection
