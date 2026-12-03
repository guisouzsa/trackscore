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
        <div class="tile"><strong>{{ $counts['albums'] }}</strong><span>álbuns avaliados</span></div>
        <div class="tile"><strong>{{ $counts['tracks'] }}</strong><span>músicas avaliadas</span></div>
        <div class="tile"><strong>{{ $avg ? number_format($avg, 2, ',', '') : '—' }}</strong><span>nota média</span></div>
        <div class="tile"><strong>{{ $counts['favAlbums'] }}</strong><span>álbuns favoritos</span></div>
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
