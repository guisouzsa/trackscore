@extends('layouts.app')
@section('title', 'Descobrir')
@section('content')
<div class="container page">
    <div class="page-head">
        <div><p class="eyebrow">Descobrir</p><h1>Música para descobrir</h1><p class="lead">Paradas reais do Deezer, lançamentos recentes e o que a comunidade do TrackScore está avaliando.</p></div>
    </div>

    <div class="chips" aria-label="Gênero">
        <a class="chip" href="{{ route('discover', array_filter(['tipo' => $type])) }}" aria-current="{{ $genre === 0 ? 'true' : 'false' }}">Todos os gêneros</a>
        @foreach($genres as $g)
            <a class="chip" href="{{ route('discover', array_filter(['genero' => $g['id'], 'tipo' => $type])) }}" aria-current="{{ $genre === $g['id'] ? 'true' : 'false' }}">{{ $g['name'] }}</a>
        @endforeach
    </div>
    <div class="chips" style="margin-top:var(--s-3)" aria-label="Tipo de lançamento">
        @foreach(['' => 'Todos os tipos', 'album' => 'Álbuns', 'ep' => 'EPs', 'single' => 'Singles'] as $k => $label)
            <a class="chip" href="{{ route('discover', array_filter(['genero' => $genre ?: null, 'tipo' => $k])) }}" aria-current="{{ ($type ?? '') === $k ? 'true' : 'false' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($sourcesDown)
        <div class="alert" role="alert" style="margin-top:var(--s-5)"><x-icon name="alert" /><span>As fontes musicais externas estão indisponíveis agora. As seções da comunidade abaixo continuam funcionando.</span></div>
    @endif

    @if(count($chartAlbums))
        <x-section :title="$genre ? 'Em alta no gênero' : 'Em alta'" sub="Parada de álbuns do Deezer">
            <div class="grid-covers">@foreach($chartAlbums as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @elseif(! $sourcesDown)
        <x-section title="Em alta"><x-empty icon="music" title="Nada com esses filtros" text="Tente outro gênero ou tipo de lançamento." /></x-section>
    @endif

    @if(count($recent))
        <x-section title="Lançamentos recentes" sub="Álbuns em alta lançados nos últimos 5 meses (datas conferidas na fonte)">
            <div class="rail">@foreach($recent as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @endif
    @if(count($recentSingles))
        <x-section title="Singles e EPs recentes">
            <div class="rail">@foreach($recentSingles as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @endif

    @if(count($chartArtists))
        <x-section title="Artistas em destaque">
            <div class="rail">@foreach($chartArtists as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @endif

    @if(count($brazil))
        <x-section title="Álbuns brasileiros" sub="MPB, sertanejo, samba/pagode, rap/funk e axé/forró">
            <div class="rail">@foreach($brazil as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @endif

    @if(count($chartTracks))
        <x-section title="Músicas em alta">
            <div class="panel-flat" style="padding:var(--s-2)">
                @foreach($chartTracks as $i => $t)
                    <a class="media-row" href="{{ $t['url_local_or_resolve'] }}">
                        <span class="muted" style="width:22px;text-align:right;font-variant-numeric:tabular-nums">{{ $i + 1 }}</span>
                        <x-cover :src="$t['cover'] ?? null" :alt="$t['title']" :size="120" />
                        <div class="grow"><div class="t">{{ $t['title'] }}</div><div class="s">{{ $t['artist'] }}@if($t['album'] ?? null) · {{ $t['album'] }}@endif</div></div>
                        <div class="end">{{ \App\Support\Music\Normalizer::duration($t['duration_ms'] ?? null) }}</div>
                    </a>
                @endforeach
            </div>
        </x-section>
    @endif

    <x-section title="No catálogo da comunidade" sub="Dados reais de avaliações do TrackScore. Médias mostram a quantidade de avaliações.">
        <form method="GET" action="{{ route('discover') }}" class="panel" style="margin-bottom:var(--s-5)">
            @if($genre)<input type="hidden" name="genero" value="{{ $genre }}">@endif @if($type)<input type="hidden" name="tipo" value="{{ $type }}">@endif
            <div class="form-row">
                <div class="field" style="margin:0"><label for="f-ordem">Ordenar por</label>
                    <select class="select" id="f-ordem" name="ordem">
                        @foreach(['nota' => 'Mais bem avaliados', 'populares' => 'Mais avaliados', 'recentes' => 'Adicionados recentemente', 'raros' => 'Pouco conhecidos'] as $k => $l)<option value="{{ $k }}" @selected($filters['ordem'] === $k)>{{ $l }}</option>@endforeach
                    </select></div>
                <div class="field" style="margin:0"><label for="f-genero">Gênero</label>
                    <select class="select" id="f-genero" name="lgenero"><option value="">Todos</option>@foreach($localGenres as $g)<option value="{{ $g->id }}" @selected($filters['lgenero'] === $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                <div class="field" style="margin:0"><label for="f-ano">Ano</label>
                    <select class="select" id="f-ano" name="ano"><option value="">Todos</option>@foreach($years as $y)<option value="{{ $y }}" @selected($filters['ano'] === (int) $y)>{{ $y }}</option>@endforeach</select></div>
                <div class="field" style="margin:0"><label for="f-tipo">Tipo</label>
                    <select class="select" id="f-tipo" name="ltipo"><option value="">Todos</option>@foreach(['album' => 'Álbum', 'ep' => 'EP', 'single' => 'Single', 'live' => 'Ao vivo', 'compilation' => 'Coletânea', 'soundtrack' => 'Trilha sonora'] as $k => $l)<option value="{{ $k }}" @selected($filters['ltipo'] === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field" style="margin:0"><label for="f-nota">Nota mínima</label>
                    <select class="select" id="f-nota" name="nota"><option value="">Qualquer</option>@foreach([3, 3.5, 4, 4.5] as $n)<option value="{{ $n }}" @selected($filters['nota'] == $n)>{{ number_format($n, 1, ',', '') }}+</option>@endforeach</select></div>
            </div>
            <div class="row" style="margin-top:var(--s-4)"><button class="btn btn-primary btn-sm" type="submit">Aplicar filtros</button><a class="btn btn-ghost btn-sm" href="{{ route('discover', array_filter(['genero' => $genre ?: null, 'tipo' => $type])) }}">Limpar</a></div>
        </form>
        @if($community->isNotEmpty())
            <div class="grid-covers">@foreach($community as $album)<x-album-card :album="$album" />@endforeach</div>
        @else
            <x-empty icon="star" title="Nenhum álbum avaliado com esses filtros" text="Quando a comunidade avaliar álbuns, eles aparecem aqui ranqueados pelas notas reais." />
        @endif
    </x-section>

    @if($lists->isNotEmpty())
        <x-section title="Listas populares" :href="route('lists.index')">
            <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $list)<x-list-card :list="$list" />@endforeach</div>
        </x-section>
    @endif
</div>
@endsection
