@extends('layouts.app')
@section('title', $q ? 'Busca: '.$q : 'Buscar')
@php
    $has = count($artists) + count($albums) + count($singles) + count($tracks) + $users->count() + $lists->count();
    $show = fn ($key) => ! $tipo || $tipo === $key;
    $tabs = ['' => 'Tudo', 'artistas' => 'Artistas', 'albuns' => 'Álbuns', 'musicas' => 'Músicas', 'usuarios' => 'Pessoas', 'listas' => 'Listas'];
@endphp
@section('content')
<div class="container page">
    <div class="page-head" style="margin-bottom:var(--s-4)">
        <div>
            <p class="eyebrow">Buscar</p>
            <h1>@if($q)Resultados para “{{ $q }}”@else Encontre o que avaliar @endif</h1>
            @unless($q)<p class="lead">Pesquise artistas, álbuns, singles, EPs, músicas, pessoas e listas em um só lugar.</p>@endunless
        </div>
    </div>

    <form action="{{ route('search') }}" method="GET" class="row" style="margin-bottom:var(--s-5);flex-wrap:nowrap" role="search">
        <label class="sr-only" for="q-main">Buscar</label>
        <input class="input" id="q-main" type="search" name="q" value="{{ $q }}" placeholder="Ex.: Lana Del Rey, Clube da Esquina, Summertime Sadness…" maxlength="120" @if(! $q) autofocus @endif>
        <button class="btn btn-primary" type="submit">Buscar</button>
    </form>

    @if($q && mb_strlen($q) >= 2)
        <nav class="tabs" aria-label="Filtrar resultados">
            @foreach($tabs as $key => $label)
                <a href="{{ route('search', ['q' => $q] + ($key ? ['tipo' => $key] : [])) }}" aria-current="{{ ($tipo ?? '') === $key ? 'page' : 'false' }}">{{ $label }}</a>
            @endforeach
        </nav>

        @if($meta['degraded'] && $meta['sources'])
            <div class="alert info" role="status" style="margin-bottom:var(--s-4)"><x-icon name="info" /><span>Poucos resultados nas fontes principais — complementamos com fontes de reserva ({{ implode(', ', $meta['sources']) }}).</span></div>
        @elseif(! $meta['sources'])
            <div class="alert" role="alert" style="margin-bottom:var(--s-4)"><x-icon name="alert" /><span>As fontes musicais externas estão indisponíveis agora. Mostrando apenas o que já está no catálogo do TrackScore.</span></div>
        @endif

        @if(! $has)
            <x-empty icon="search" title="Nada encontrado" text="Confira a grafia ou tente buscar só pelo nome do artista. Também pesquisamos por música e por artista + música." />
        @endif

        @if($show('artistas') && count($artists))
            <x-section title="Artistas" style="margin-top:var(--s-5)">
                <div class="rail">@foreach(array_slice($artists, 0, $tipo ? 20 : 8) as $item)<x-item-card :item="$item" />@endforeach</div>
            </x-section>
        @endif

        @if($show('albuns') && count($albums))
            <x-section title="Álbuns" style="margin-top:var(--s-6)">
                <div class="grid-covers">@foreach(array_slice($albums, 0, $tipo ? 40 : 10) as $item)<x-item-card :item="$item" />@endforeach</div>
            </x-section>
        @endif

        @if($show('albuns') && count($singles))
            <x-section title="Singles e EPs" style="margin-top:var(--s-6)">
                <div class="grid-covers">@foreach(array_slice($singles, 0, $tipo ? 40 : 8) as $item)<x-item-card :item="$item" />@endforeach</div>
            </x-section>
        @endif

        @if($show('musicas') && count($tracks))
            <x-section title="Músicas" style="margin-top:var(--s-6)">
                <div class="panel-flat" style="padding:var(--s-2)">
                    @foreach(array_slice($tracks, 0, $tipo ? 30 : 8) as $t)
                        <a class="media-row" href="{{ $t['url_local_or_resolve'] }}">
                            <x-cover :src="$t['cover'] ?? null" :alt="$t['title']" :size="120" />
                            <div class="grow"><div class="t">{{ $t['title'] }}@if($t['explicit'] ?? false) <span class="tag" style="margin-left:6px">E</span>@endif</div><div class="s">{{ $t['artist'] }}@if($t['album'] ?? null) · {{ $t['album'] }}@endif</div></div>
                            <div class="end">{{ \App\Support\Music\Normalizer::duration($t['duration_ms'] ?? null) }}</div>
                        </a>
                    @endforeach
                </div>
            </x-section>
        @endif

        @if($show('usuarios') && $users->isNotEmpty())
            <x-section title="Pessoas" style="margin-top:var(--s-6)">
                <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
                    @foreach($users as $u)
                        <a class="panel-flat media-row" href="{{ route('profile.show', $u->username) }}"><x-avatar :user="$u" /><div class="grow"><div class="t">{{ $u->shownName() }}</div><div class="s">{{ '@'.$u->username }}</div></div></a>
                    @endforeach
                </div>
            </x-section>
        @endif

        @if($show('listas') && $lists->isNotEmpty())
            <x-section title="Listas" style="margin-top:var(--s-6)">
                <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $list)<x-list-card :list="$list" />@endforeach</div>
            </x-section>
        @endif
    @else
        @if($history->isNotEmpty())
            <section>
                <div class="section-head"><h2>Pesquisas recentes</h2>
                    <form method="POST" action="{{ route('search.history.clear') }}" data-confirm="O histórico de buscas será apagado." data-confirm-title="Limpar histórico?" data-confirm-action="Limpar">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm" type="submit">Limpar</button></form></div>
                <div class="chips">@foreach($history as $h)<a class="chip" href="{{ route('search', ['q' => $h->term]) }}">{{ $h->term }}</a>@endforeach</div>
            </section>
        @endif
        <x-section title="Sem ideia do que buscar?" sub="Veja o que está em alta e comece a avaliar.">
            <a class="btn btn-ghost" href="{{ route('discover') }}"><x-icon name="compass" /> Ir para Descobrir</a>
        </x-section>
    @endif
</div>
@endsection
