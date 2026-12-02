@extends('layouts.app')
@section('title', 'Estatísticas')
@section('content')
<div class="container page">
    <div class="page-head">
        <div><p class="eyebrow">Diário musical</p><h1>Estatísticas{{ $year ? ' de '.$year : '' }}</h1>
            <p class="lead">Calculadas a partir das <strong>suas avaliações no TrackScore</strong>. Não são dados de reprodução — o que você avaliou não é, necessariamente, tudo o que você ouviu.</p></div>
        <div class="row">
            @if($year)<a class="btn btn-light" href="{{ route('stats.wrapped', $year) }}"><x-icon name="sparkle" /> Retrospectiva {{ $year }}</a>@endif
        </div>
    </div>
    <div class="chips" style="margin-bottom:var(--s-5)"><a class="chip" href="{{ route('stats.index') }}" aria-current="{{ $year ? 'false' : 'true' }}">Sempre</a>@foreach($years as $y)<a class="chip" href="{{ route('stats.index', ['ano' => $y]) }}" aria-current="{{ $year == $y ? 'true' : 'false' }}">{{ $y }}</a>@endforeach</div>

    @if(! $totalAlbums && ! $totalTracks)
        <x-empty icon="chart" title="Ainda não há o que mostrar" text="Avalie álbuns e músicas para construir seu histórico e ver gráficos aqui."><a class="btn btn-primary" href="{{ route('search') }}">Começar a avaliar</a></x-empty>
    @else
        <div class="tiles">
            <div class="tile"><strong>{{ $totalAlbums }}</strong><span>álbuns avaliados</span></div>
            <div class="tile"><strong>{{ $totalTracks }}</strong><span>músicas avaliadas</span></div>
            <div class="tile"><strong>{{ $average ? number_format($average, 2, ',', '') : '—' }}</strong><span>nota média (álbuns)</span></div>
            <div class="tile"><strong>{{ $favorites }}</strong><span>álbuns favoritos</span></div>
        </div>

        <div class="grid-2" style="margin-top:var(--s-5)">
            <div class="panel"><h3>Distribuição das notas</h3>
                @php $max = max(1, max($distribution)); @endphp
                <div class="bars wide" role="img" aria-label="Distribuição das notas de álbuns">@foreach($distribution as $note => $qtd)<div class="bar" title="{{ $qtd }} × {{ $note }}"><span>{{ $qtd ?: '' }}</span><i style="height:{{ $qtd ? max(4, $qtd / $max * 100) : 0 }}%"></i><span>{{ rtrim(rtrim($note, '0'), '.') }}</span></div>@endforeach</div></div>
            <div class="panel"><h3>Avaliações por mês</h3>
                @if($monthly->isEmpty())<p class="muted">Sem dados no período.</p>@else
                    @php $mmax = max(1, $monthly->max()); @endphp
                    <div class="bars wide" role="img" aria-label="Avaliações por mês">@foreach($monthly as $m => $qtd)<div class="bar" title="{{ $qtd }} em {{ $m }}"><span>{{ $qtd }}</span><i style="height:{{ max(4, $qtd / $mmax * 100) }}%"></i><span>{{ substr($m, 5) }}/{{ substr($m, 2, 2) }}</span></div>@endforeach</div>
                @endif</div>
        </div>

        <div class="grid-2" style="margin-top:var(--s-5)">
            <div class="panel"><h3>Artistas mais avaliados</h3>
                @forelse($topArtists as $a)<a class="row-between" style="padding:8px 0;border-top:1px solid var(--line)" href="{{ route('artists.show', $a->slug) }}"><span>{{ $a->name }}</span><span class="muted">{{ $a->c }} · ★ {{ number_format($a->a, 1, ',', '') }}</span></a>@empty<p class="muted">Sem dados.</p>@endforelse</div>
            <div class="panel"><h3>Gêneros mais presentes</h3>
                @forelse($topGenres as $g)<div class="row-between" style="padding:8px 0;border-top:1px solid var(--line)"><span>{{ $g->name }}</span><span class="muted">{{ $g->c }}</span></div>@empty<p class="muted">Os gêneros aparecem quando as fontes informam o gênero dos álbuns avaliados.</p>@endforelse</div>
        </div>

        <div class="grid-2" style="margin-top:var(--s-5)">
            <div class="panel"><h3>Álbuns mais bem avaliados por você</h3>@foreach($best as $r)<a class="media-row" style="padding:6px 0" href="{{ route('albums.show', $r->album->slug) }}"><x-cover :src="$r->album->cover_url" :alt="$r->album->title" :size="120" style="width:46px" /><div class="grow"><div class="t">{{ $r->album->title }}</div><div class="s">{{ $r->album->artists->pluck('name')->join(', ') }}</div></div><div class="score"><x-stars :value="$r->rating" :size="12" /></div></a>@endforeach</div>
            <div class="panel"><h3>Últimas avaliações</h3>@foreach($latest as $r)<a class="media-row" style="padding:6px 0" href="{{ route('albums.show', $r->album->slug) }}"><x-cover :src="$r->album->cover_url" :alt="$r->album->title" :size="120" style="width:46px" /><div class="grow"><div class="t">{{ $r->album->title }}</div><div class="s">{{ $r->created_at->format('d/m/Y') }}</div></div><div class="score"><x-stars :value="$r->rating" :size="12" /></div></a>@endforeach</div>
        </div>
    @endif

    <section class="panel" style="margin-top:var(--s-5)">
        <h3>Spotify — o que você realmente ouviu <span class="tag" style="margin-left:8px">opcional</span></h3>
        @if($spotify === null)
            <p class="text-2" style="margin-bottom:var(--s-3)">Conecte sua conta Spotify para ver artistas e músicas mais ouvidos (dados de reprodução, separados das avaliações).</p>
            <a class="btn btn-ghost btn-sm" href="{{ route('settings.edit') }}#spotify">Configurar conexão</a>
        @elseif(! empty($spotify['error']))
            <div class="alert"><x-icon name="alert" /><span>{{ $spotify['error'] }}</span></div>
        @else
            <div class="grid-2"><div><p class="label">Artistas mais ouvidos (últimos meses)</p>@foreach($spotify['artists'] as $a)<div class="row-between" style="padding:6px 0;border-top:1px solid var(--line)"><span>{{ $a['name'] }}</span></div>@endforeach</div>
                <div><p class="label">Músicas mais ouvidas</p>@foreach($spotify['tracks'] as $t)<div class="row-between" style="padding:6px 0;border-top:1px solid var(--line)"><span>{{ $t['name'] }} <span class="muted">— {{ $t['artist'] }}</span></span></div>@endforeach</div></div>
        @endif
    </section>
</div>
@endsection
