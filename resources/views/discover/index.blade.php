@extends('layouts.app')
@section('title', 'Explorer')
@section('content')
@php
    $q = fn (array $extra = []) => array_filter(array_merge(['genero' => $genre ?: null, 'tipo' => $type], $extra));
@endphp
<div class="container page" data-explorer data-url-data="{{ route('discover.data') }}" data-url-refresh="{{ route('discover.refresh', 'CAT') }}" data-genre="{{ $genre }}" data-type="{{ $type }}">
    <div class="page-head">
        <div><p class="eyebrow">Explorer</p><h1>Radar global de música</h1>
            <p class="lead">O que está acontecendo na música agora, segundo as paradas do Deezer e do Apple Music. Não depende de notas nem de avaliações do Track Score.</p></div>
        <p class="xp-status" data-xp-status role="status" aria-live="polite"></p>
    </div>

    <div class="chips" aria-label="Gênero" data-xp-chips="genero">
        <a class="chip" href="{{ route('discover', $q(['genero' => null])) }}" data-xp-filter data-genero="0" aria-current="{{ $genre === 0 ? 'true' : 'false' }}">Todos os gêneros</a>
        @foreach($genres as $g)
            <a class="chip" href="{{ route('discover', $q(['genero' => $g['id']])) }}" data-xp-filter data-genero="{{ $g['id'] }}" aria-current="{{ $genre === $g['id'] ? 'true' : 'false' }}">{{ $g['name'] }}</a>
        @endforeach
    </div>
    <div class="chips" style="margin-top:var(--s-3)" aria-label="Tipo de lançamento" data-xp-chips="tipo">
        @foreach(['' => 'Todos os tipos', 'album' => 'Álbuns', 'ep' => 'EPs', 'single' => 'Singles'] as $k => $label)
            <a class="chip" href="{{ route('discover', $q(['tipo' => $k ?: null])) }}" data-xp-filter data-tipo="{{ $k }}" aria-current="{{ ($type ?? '') === $k ? 'true' : 'false' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div data-xp-root>
        @foreach($sections as $cat => $v)@include('discover.partials.section', ['v' => $v])@endforeach
    </div>
    <noscript><p class="xp-note">Sem JavaScript, os dados são os últimos guardados e não são atualizados ao abrir a página.</p></noscript>
</div>
@endsection
