@php
    $total = array_sum($distribution);
    $max = max($distribution) ?: 1;
    $ranges = ['week' => 'Semanal'] + \App\Services\Spotify\SpotifyStats::RANGES;
    $range = in_array(request('periodo'), array_keys($ranges), true) ? request('periodo') : 'medium_term';
    $isWeek = $range === 'week';
@endphp
<p class="muted" style="margin-bottom:var(--s-4);font-size:.88rem">Estas estatísticas vêm das <strong>avaliações feitas no Track Score</strong>. Os dados de reprodução do Spotify aparecem separados, mais abaixo.</p>
@if($total === 0)
    <x-empty icon="chart" title="Ainda não há avaliações para gerar estatísticas" />
@else
    <div class="tiles">
        <div class="tile glass"><strong>{{ $counts['albums'] }}</strong><span>álbuns avaliados</span></div>
        <div class="tile"><strong>{{ $counts['tracks'] }}</strong><span>músicas avaliadas</span></div>
        <div class="tile"><strong>{{ $avg ? number_format($avg, 2, ',', '') : '—' }}</strong><span>nota média</span></div>
        <div class="tile"><strong>{{ $counts['favAlbums'] }}</strong><span>álbuns favoritos</span></div>
    </div>
    @php
        $cur = $compare['current']; $prev = $compare['previous'];
        $delta = fn ($a, $b) => $b ? (($a - $b) >= 0 ? '+' : '−').abs($a - $b) : ($a ? '+'.$a : '0');
        $mm = max(collect($monthly)->max('count'), 1); $moodTotal = max(array_sum($mood), 1);
    @endphp
    <div class="grid-2 stats-top" style="margin-top:var(--s-5)">
        <section class="panel glass"><h3>Últimos 30 dias <span class="opt">vs. 30 dias anteriores</span></h3>
            <dl class="cmp">
                <div><dt>Álbuns avaliados</dt><dd><b>{{ $cur['albums'] }}</b> <small>{{ $delta($cur['albums'], $prev['albums']) }} ({{ $prev['albums'] }} antes)</small></dd></div>
                <div><dt>Músicas avaliadas</dt><dd><b>{{ $cur['tracks'] }}</b> <small>{{ $delta($cur['tracks'], $prev['tracks']) }} ({{ $prev['tracks'] }} antes)</small></dd></div>
                <div><dt>Nota média dos álbuns</dt><dd><b>{{ $cur['avg'] ? number_format($cur['avg'], 2, ',', '') : '—' }}</b> <small>{{ $prev['avg'] ? 'antes: '.number_format($prev['avg'], 2, ',', '') : 'sem avaliações antes' }}</small></dd></div>
            </dl>
        </section>
        <section class="panel"><h3>Avaliações positivas, medianas e negativas</h3>
            <div class="mood" role="img" aria-label="{{ $mood['positive'] }} positivas, {{ $mood['mid'] }} intermediárias, {{ $mood['negative'] }} negativas">
                <i class="pos" style="flex:{{ $mood['positive'] }}"></i><i class="mid" style="flex:{{ $mood['mid'] }}"></i><i class="neg" style="flex:{{ $mood['negative'] }}"></i>
            </div>
            <ul class="mood-legend"><li><i class="pos"></i>Positivas (4 a 5): {{ $mood['positive'] }} · {{ round($mood['positive'] / $moodTotal * 100) }}%</li><li><i class="mid"></i>Intermediárias (2,5 a 3,5): {{ $mood['mid'] }} · {{ round($mood['mid'] / $moodTotal * 100) }}%</li><li><i class="neg"></i>Negativas (0,5 a 2): {{ $mood['negative'] }} · {{ round($mood['negative'] / $moodTotal * 100) }}%</li></ul>
            <p class="glass-note">Metodologia: contagem de álbuns avaliados por faixa de nota. As faixas são definições do Track Score.</p>
        </section>
        <section class="panel" style="grid-column:1/-1"><h3>Avaliações por mês <span class="opt">últimos 12 meses</span></h3>
            <div class="bars wide months">@foreach($monthly as $m)<div class="bar" title="{{ $m['count'] }} avaliações{{ $m['avg'] ? ', média '.number_format($m['avg'], 2, ',', '') : '' }}"><i style="height:{{ $m['count'] ? max(4, $m['count'] / $mm * 100) : 0 }}%"></i><span>{{ $m['label'] }}</span></div>@endforeach</div>
            <p class="glass-note">Contagem de álbuns avaliados por mês (data da avaliação no Track Score).</p>
        </section>
        @if($newArtists->isNotEmpty())
        <section class="panel" style="grid-column:1/-1"><h3>Descobertas recentes <span class="opt">artistas avaliados pela 1ª vez nos últimos 30 dias</span></h3>
            <div class="chips">@foreach($newArtists as $a)<a class="chip" href="{{ route('artists.show', $a->slug) }}">{{ $a->name }}</a>@endforeach</div>
        </section>
        @endif
    </div>
    <div class="grid-2" style="margin-top:var(--s-5)">
        <section class="panel"><h3>Distribuição das notas</h3>
            <div class="bars wide">@foreach($distribution as $k => $n)<div class="bar" title="{{ $n }} com nota {{ str_replace('.', ',', $k) }}"><i style="height:{{ max(3, $n / $max * 100) }}%"></i><span>{{ str_replace(',0', '', str_replace('.', ',', $k)) }}</span></div>@endforeach</div>
        </section>
        <section class="panel"><h3>Avaliações por ano</h3>
            @php $ym = max($byYear->max() ?: 1, 1); @endphp
            <div class="hbars">@foreach($byYear as $y => $c)<div class="hbar"><span class="name">{{ $y }}</span><span class="track"><i style="width:{{ $c / $ym * 100 }}%"></i></span><span class="val">{{ $c }}</span></div>@endforeach</div>
        </section>
        <section class="panel"><h3>Artistas mais avaliados</h3>
            @php $am = max($topArtists->max('reviews_count') ?: 1, 1); @endphp
            <div class="hbars">@foreach($topArtists as $a)<div class="hbar"><a class="name" href="{{ route('artists.show', $a->slug) }}">{{ $a->name }}</a><span class="track"><i style="width:{{ $a->reviews_count / $am * 100 }}%"></i></span><span class="val">{{ $a->reviews_count }}</span></div>@endforeach</div>
        </section>
        <section class="panel"><h3>Gêneros mais avaliados</h3>
            @if($topGenres->isEmpty())<p class="muted" style="font-size:.9rem">Os álbuns avaliados ainda não têm gêneros no catálogo.</p>
            @else @php $gm = max($topGenres->max('c'), 1); @endphp<div class="hbars">@foreach($topGenres as $g)<div class="hbar"><span class="name">{{ $g->name }}</span><span class="track"><i style="width:{{ $g->c / $gm * 100 }}%"></i></span><span class="val">{{ $g->c }}</span></div>@endforeach</div>@endif
        </section>
    </div>
    @if($best->isNotEmpty())
        <x-section title="Melhores notas"><div class="rail">@foreach($best as $r)<x-album-card :album="$r->album" :rating="$r->rating" />@endforeach</div></x-section>
    @endif
@endif

@if($spotify !== null || $isMe)
@include('partials.spotify-panel')
@endif
