@extends('layouts.app')
@section('title', $list->title.' — lista de '.$list->user->shownName())
@section('content')
@php $covers = $list->coverUrls(4); $count = $list->albums->count() + $list->tracks->count(); @endphp
<div class="container page">
    <header class="detail-head" style="padding-top:0">
        <div class="mosaic {{ count($covers) < 2 ? 'single' : '' }}" style="aspect-ratio:1;border-radius:var(--r-lg)">@forelse($covers as $c)<x-cover :src="$c" :size="400" />@empty<x-cover :alt="$list->title" />@endforelse</div>
        <div>
            <p class="eyebrow">Lista {{ $list->is_public ? '' : '· privada' }}</p>
            <h1>{{ $list->title }}</h1>
            <p class="by">por <a class="link" href="{{ route('profile.show', $list->user->username) }}">{{ $list->user->shownName() }}</a> · {{ $count }} {{ $count === 1 ? 'item' : 'itens' }} · criada em {{ $list->created_at->format('d/m/Y') }}</p>
            @if($list->description)<p class="text-2" style="margin-top:var(--s-3);max-width:60ch;white-space:pre-line">{{ $list->description }}</p>@endif
            <div class="actions-row">
                @auth
                    <form method="POST" action="{{ route('lists.like', $list) }}" class="inline-form">@csrf<button class="btn btn-ghost {{ $liked ? 'is-active' : '' }}" type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}"><x-icon name="heart" fill="{{ $liked ? 'currentColor' : 'none' }}" /> {{ $likes }}</button></form>
                @else
                    <a class="btn btn-ghost" href="{{ route('login') }}"><x-icon name="heart" /> {{ $likes }}</a>
                @endauth
                <button class="btn btn-ghost" type="button" data-share="{{ $list->url() }}"><x-icon name="share" /> Compartilhar</button>
                @if($canEdit)<a class="btn btn-ghost" href="{{ route('lists.edit', $list) }}"><x-icon name="edit" /> Editar</a>@endif
            </div>
        </div>
    </header>

    @if($count === 0)
        <x-empty icon="music" title="Esta lista está vazia" :text="$canEdit ? 'Abra um álbum ou uma música e use “Adicionar à lista”.' : null">@if($canEdit)<a class="btn btn-primary" href="{{ route('search') }}">Buscar para adicionar</a>@endif</x-empty>
    @endif

    @if($list->albums->isNotEmpty())
        <x-section title="Álbuns" style="margin-top:var(--s-5)">
            <div class="panel-flat" style="padding:var(--s-2)">
                @foreach($list->albums as $i => $album)
                    <div class="media-row">
                        <span class="muted" style="width:24px;text-align:right;font-variant-numeric:tabular-nums">{{ $i + 1 }}</span>
                        <a href="{{ route('albums.show', $album->slug) }}"><x-cover :src="$album->cover_url" :alt="$album->title" :size="120" /></a>
                        <div class="grow"><a class="t" style="display:block" href="{{ route('albums.show', $album->slug) }}">{{ $album->title }}</a><div class="s">{{ $album->artists->pluck('name')->join(', ') }}@if($album->release_year) · {{ $album->release_year }}@endif</div></div>
                        @if($canEdit)
                            <div class="row" style="gap:2px;flex-wrap:nowrap">
                                <form method="POST" action="{{ route('lists.items.move', [$list, 'album', $album->id]) }}" class="inline-form">@csrf<input type="hidden" name="direction" value="up"><button class="icon-btn" type="submit" aria-label="Subir {{ $album->title }}" @disabled($loop->first)><x-icon name="arrow-up" /></button></form>
                                <form method="POST" action="{{ route('lists.items.move', [$list, 'album', $album->id]) }}" class="inline-form">@csrf<input type="hidden" name="direction" value="down"><button class="icon-btn" type="submit" aria-label="Descer {{ $album->title }}" @disabled($loop->last)><x-icon name="arrow-down" /></button></form>
                                <form method="POST" action="{{ route('lists.items.remove', [$list, 'album', $album->id]) }}" class="inline-form" data-confirm="Remover “{{ $album->title }}” da lista?" data-confirm-title="Remover item?">@csrf @method('DELETE')<button class="icon-btn" type="submit" aria-label="Remover {{ $album->title }}"><x-icon name="x" /></button></form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-section>
    @endif

    @if($list->tracks->isNotEmpty())
        <x-section title="Músicas">
            <div class="panel-flat" style="padding:var(--s-2)">
                @foreach($list->tracks as $i => $t)
                    <div class="media-row">
                        <span class="muted" style="width:24px;text-align:right">{{ $i + 1 }}</span>
                        <a href="{{ route('tracks.show', $t->slug) }}"><x-cover :src="$t->cover_url" :alt="$t->title" :size="120" /></a>
                        <div class="grow"><a class="t" style="display:block" href="{{ route('tracks.show', $t->slug) }}">{{ $t->title }}</a><div class="s">{{ $t->artistNames() }}@if($t->album) · {{ $t->album->title }}@endif</div></div>
                        @if($canEdit)
                            <div class="row" style="gap:2px;flex-wrap:nowrap">
                                <form method="POST" action="{{ route('lists.items.move', [$list, 'track', $t->id]) }}" class="inline-form">@csrf<input type="hidden" name="direction" value="up"><button class="icon-btn" type="submit" aria-label="Subir {{ $t->title }}" @disabled($loop->first)><x-icon name="arrow-up" /></button></form>
                                <form method="POST" action="{{ route('lists.items.move', [$list, 'track', $t->id]) }}" class="inline-form">@csrf<input type="hidden" name="direction" value="down"><button class="icon-btn" type="submit" aria-label="Descer {{ $t->title }}" @disabled($loop->last)><x-icon name="arrow-down" /></button></form>
                                <form method="POST" action="{{ route('lists.items.remove', [$list, 'track', $t->id]) }}" class="inline-form" data-confirm="Remover “{{ $t->title }}” da lista?" data-confirm-title="Remover item?">@csrf @method('DELETE')<button class="icon-btn" type="submit" aria-label="Remover {{ $t->title }}"><x-icon name="x" /></button></form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-section>
    @endif

    <section class="section" id="comentarios" style="max-width:760px">
        <div class="section-head"><h2>Comentários</h2></div>
        <div class="comments" style="border:0;padding:0">
            @forelse($comments as $comment)@include('partials.comment', ['comment' => $comment, 'action' => route('lists.comment', $list)])@empty<p class="muted">Nenhum comentário ainda.</p>@endforelse
        </div>
        @auth
            <form method="POST" action="{{ route('lists.comment', $list) }}" style="margin-top:var(--s-4)">@csrf
                <div class="field"><label class="sr-only" for="lc">Comentar</label><textarea class="textarea" id="lc" name="body" maxlength="1000" required placeholder="Comente esta lista…"></textarea>@error('body')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                <button class="btn btn-ghost" type="submit">Comentar</button></form>
        @else
            <p class="muted"><a class="link" href="{{ route('login') }}">Entre</a> para comentar.</p>
        @endauth
    </section>
</div>
@endsection
