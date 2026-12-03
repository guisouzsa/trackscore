@extends('layouts.app')
@section('title', 'Colagens')
@section('content')
<div class="container page">
    <div class="page-head"><div><p class="eyebrow">Colagens</p><h1>Suas colagens</h1><p class="lead">Crie imagens para Stories e posts com seus dados do Track Score, do Spotify ou dos dois.</p></div>
        <form method="POST" action="{{ route('collages.store') }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="plus" /> Nova colagem</button></form></div>
    @if($lists->isNotEmpty())
        <section class="panel" style="margin-bottom:var(--s-5)"><h3>Começar a partir de uma lista</h3>
            <div class="chips">@foreach($lists as $l)<form method="POST" action="{{ route('collages.store') }}">@csrf<input type="hidden" name="list" value="{{ $l->id }}"><button class="chip" type="submit">{{ $l->title }} ({{ $l->albums_count }})</button></form>@endforeach</div></section>
    @endif
    @if($collages->isEmpty())
        <x-empty icon="disc" title="Nenhuma colagem ainda" text="Crie uma do zero ou a partir de uma das suas listas."></x-empty>
    @else
        <div class="col-cards">
            @foreach($collages as $c)
                <article class="col-card">@php($shown = collect($c->items)->take(4))<a href="{{ route('collages.edit', $c) }}" class="thumbs" data-n="{{ $shown->count() }}" aria-label="Editar {{ $c->title }}">
                    @forelse($shown as $it)@php($ref = $it['ref'] ?? $it['id'] ?? null)<span>@if(($it['src'] ?? 'ts') === 'ts' && ($it['kind'] ?? 'album') === 'album' && ! empty($covers[$ref]))<img src="{{ \App\Support\Music\Images::cover($covers[$ref], 300) }}" alt="" loading="lazy">@endif</span>@empty<span class="is-empty" aria-hidden="true"><x-icon name="disc" /></span>@endforelse</a>
                    <div class="meta"><b>{{ $c->title }}</b><small>{{ count($c->items ?? []) }} itens · {{ $c->is_public ? 'link público' : 'privada' }}</small></div>
                    <div class="row-actions"><a class="btn-text" href="{{ route('collages.edit', $c) }}">Editar</a><form method="POST" action="{{ route('collages.duplicate', $c) }}">@csrf<button class="btn-text" type="submit">Duplicar</button></form>
                    <form method="POST" action="{{ route('collages.destroy', $c) }}" data-confirm="A colagem será excluída. Os álbuns não são afetados." data-confirm-title="Excluir colagem?">@csrf @method('DELETE')<button class="btn-text" type="submit">Excluir</button></form></div></article>
            @endforeach
        </div>
    @endif
</div>
@endsection
