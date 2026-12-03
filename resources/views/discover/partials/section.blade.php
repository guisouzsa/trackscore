@php
    $cat = $v['cat'];
    $titles = [
        'popular' => $genre ? 'Mais populares no gênero' : 'Mais populares agora',
        'plays' => 'Mais ouvidos', 'rising' => 'Em crescimento', 'releases' => 'Lançamentos recentes',
        'artists' => 'Artistas populares', 'brazil' => 'Brasil em alta', 'tracks' => 'Músicas populares',
    ];
@endphp
<section class="section xp" data-xp-section="{{ $cat }}" data-state="{{ $v['state'] }}" data-hash="{{ $v['hash'] }}" aria-labelledby="xp-h-{{ $cat }}">
    <div class="section-head">
        <div><h2 id="xp-h-{{ $cat }}">{{ $titles[$cat] }}</h2>
            <p class="sub">{{ $v['def']['note'] }} · <span class="xp-meta" data-xp-meta>@include('discover.partials.meta')</span></p></div>
        <span class="xp-live" data-xp-live hidden>Atualizando</span>
    </div>
    <div class="xp-body" data-xp-body aria-live="polite">@include('discover.partials.body')</div>
</section>
