@extends('layouts.app')
@section('title', 'TrackScore Wrapped '.$year)
@section('content')
<div class="container page" style="max-width:900px">
    <section class="hero" style="text-align:left">
        <p class="eyebrow">TrackScore Wrapped</p>
        <h1 style="max-width:none">{{ $year }}</h1>
        <p>Sua retrospectiva em avaliações. Calculada com o que você avaliou no TrackScore em {{ $year }} — não representa reproduções.</p>
    </section>

    @if(! $count && ! $trackCount)
        <x-empty icon="chart" title="Sem avaliações em {{ $year }}" text="Avalie álbuns e músicas para montar sua retrospectiva."><a class="btn btn-primary" href="{{ route('search') }}">Buscar álbuns</a></x-empty>
    @else
        <div class="tiles" style="margin-top:var(--s-5)">
            <div class="tile"><strong>{{ $count }}</strong><span>álbuns avaliados</span></div>
            <div class="tile"><strong>{{ $trackCount }}</strong><span>músicas avaliadas</span></div>
            <div class="tile"><strong>{{ $average ? number_format($average, 2, ',', '') : '—' }}</strong><span>nota média</span></div>
        </div>
        <div class="grid-2" style="margin-top:var(--s-5)">
            @if($bestAlbum)
                <a class="panel-brand" href="{{ route('albums.show', $bestAlbum->album->slug) }}"><p class="eyebrow">Álbum mais bem avaliado</p><div class="row" style="flex-wrap:nowrap"><x-cover :src="$bestAlbum->album->cover_url" :alt="$bestAlbum->album->title" :size="250" style="width:96px;flex:none" /><div><strong style="font-size:1.2rem">{{ $bestAlbum->album->title }}</strong><div class="text-2">{{ $bestAlbum->album->artists->pluck('name')->join(', ') }}</div><x-stars :value="$bestAlbum->rating" :size="16" /></div></div></a>
            @endif
            @if($bestTrack)
                <a class="panel-brand" href="{{ route('tracks.show', $bestTrack->track->slug) }}"><p class="eyebrow">Música favorita (melhor nota)</p><strong style="font-size:1.2rem">{{ $bestTrack->track->title }}</strong><div class="text-2">{{ $bestTrack->track->artistNames() }}</div><x-stars :value="$bestTrack->rating" :size="16" /></a>
            @endif
            @if($topArtist)<div class="panel-brand"><p class="eyebrow">Artista mais presente</p><strong style="font-size:1.4rem">{{ $topArtist }}</strong></div>@endif
            @if($topGenre)<div class="panel-brand"><p class="eyebrow">Gênero predominante</p><strong style="font-size:1.4rem">{{ $topGenre }}</strong></div>@endif
            @if($discovery)
                <a class="panel-brand" href="{{ route('albums.show', $discovery->album->slug) }}"><p class="eyebrow">Melhor descoberta</p><strong style="font-size:1.2rem">{{ $discovery->album->title }}</strong><div class="text-2">{{ $discovery->album->artists->pluck('name')->join(', ') }} — pouco avaliado pela comunidade</div></a>
            @endif
        </div>
        <button class="btn btn-ghost" style="margin-top:var(--s-5)" type="button" data-share="{{ route('stats.wrapped', $year) }}"><x-icon name="share" /> Copiar link</button>
    @endif
</div>
@endsection
