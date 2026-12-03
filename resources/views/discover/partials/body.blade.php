@php($cat = $v['cat'])
@if($v['items'])
    @if($cat === 'tracks')
        <div class="panel-flat" style="padding:var(--s-2)">
            @foreach($v['items'] as $i => $t)
                <a class="media-row" href="{{ $t['url_local_or_resolve'] }}">
                    <span class="muted xp-rank">{{ $i + 1 }}</span>
                    <x-cover :src="$t['cover'] ?? null" :alt="$t['title']" :size="120" />
                    <div class="grow"><div class="t">{{ $t['title'] }}</div><div class="s">{{ $t['artist'] }}@if($t['album'] ?? null) · {{ $t['album'] }}@endif</div></div>
                    <div class="end">{{ \App\Support\Music\Normalizer::duration($t['duration_ms'] ?? null) }}</div>
                </a>
            @endforeach
        </div>
    @else
        <div class="{{ $cat === 'popular' ? 'grid-covers' : 'rail' }}">@foreach($v['items'] as $item)<x-item-card :item="$item" />@endforeach</div>
    @endif
@elseif($v['state'] === 'missing' && empty($v['failed']))
    @include('discover.partials.skeleton')
@elseif($v['state'] === 'missing')
    <x-empty icon="music" title="Fonte indisponível no momento" text="Não foi possível buscar {{ mb_strtolower($v['def']['metric']) }} agora e ainda não há dados guardados.">
        <button type="button" class="btn btn-ghost btn-sm" data-xp-retry="{{ $cat }}">Tentar de novo</button>
    </x-empty>
@elseif($cat === 'rising')
    <p class="xp-note">@if(($v['note'] ?? null) === 'history')Estamos acompanhando a parada para medir quem sobe. Esta seção aparece depois de algumas horas de histórico.@else Nenhuma subida relevante de posição{{ $v['since'] ? ' desde '.\Illuminate\Support\Carbon::createFromTimestamp($v['since'])->timezone(config('app.timezone'))->format('d/m H:i') : '' }}.@endif</p>
@else
    <x-empty icon="music" title="Nada com esses filtros" text="Tente outro gênero ou tipo de lançamento." />
@endif
