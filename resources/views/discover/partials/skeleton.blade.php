{{-- Estrutura fantasma: mesmas classes e proporções do conteúdo real (capa quadrada/redonda, título em 2 linhas, subtítulo). --}}
@php($cat = $v['cat'])
@if($cat === 'tracks')
    <div class="panel-flat xp-sk" style="padding:var(--s-2)" aria-hidden="true">
        @for($i = 1; $i <= 10; $i++)
            <div class="media-row"><span class="muted xp-rank">{{ $i }}</span><div class="cover sk"></div><div class="grow"><div class="sk sk-line" style="width:{{ 55 + ($i * 7) % 30 }}%"></div><div class="sk sk-line sm" style="width:{{ 35 + ($i * 11) % 25 }}%"></div></div><div class="end sk sk-line sm" style="width:34px"></div></div>
        @endfor
    </div>
@else
    @php($n = $cat === 'artists' ? 8 : ($cat === 'popular' ? 12 : 8))
    <div class="{{ $cat === 'popular' ? 'grid-covers' : 'rail' }} xp-sk" aria-hidden="true">
        @for($i = 0; $i < $n; $i++)
            <div class="card {{ $cat === 'artists' ? 'round' : '' }}"><div class="cover sk {{ $cat === 'artists' ? 'round' : '' }}"></div><div class="card-title"><span class="sk sk-line" style="width:{{ 70 + ($i * 13) % 25 }}%"></span></div><div class="card-sub"><span class="sk sk-line sm" style="width:{{ 40 + ($i * 17) % 30 }}%"></span></div></div>
        @endfor
    </div>
@endif
