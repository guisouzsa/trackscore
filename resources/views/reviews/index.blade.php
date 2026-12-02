@extends('layouts.app')
@section('title', 'Minhas avaliações')
@section('content')
<div class="container page">
    <div class="page-head">
        <div><p class="eyebrow">Avaliações</p><h1>Minhas avaliações</h1><p class="lead">Seu histórico de notas e opiniões sobre álbuns e músicas.</p></div>
        <a class="btn btn-primary" href="{{ route('search') }}"><x-icon name="plus" /> Nova avaliação</a>
    </div>
    <nav class="tabs"><a href="{{ route('library.index') }}">Biblioteca</a><a href="{{ route('reviews.index') }}" aria-current="page">Avaliações</a><a href="{{ route('library.index', ['aba' => 'favoritos']) }}">Favoritos</a></nav>

    <div class="row-between" style="margin-bottom:var(--s-4)"><h2 style="font-size:1.2rem">Álbuns <span class="muted">({{ $reviews->total() }})</span></h2>
        <div class="chips"><a class="chip" href="{{ route('reviews.index') }}" aria-current="{{ $order !== 'nota' ? 'true' : 'false' }}">Mais recentes</a><a class="chip" href="{{ route('reviews.index', ['ordem' => 'nota']) }}" aria-current="{{ $order === 'nota' ? 'true' : 'false' }}">Maior nota</a></div></div>

    @forelse($reviews as $review)
        <div class="review-card" style="margin-bottom:12px" id="avaliacao-{{ $review->id }}">
            <a href="{{ route('albums.show', $review->album->slug) }}"><x-cover :src="$review->album->cover_url" :alt="$review->album->title" :size="250" /></a>
            <div style="min-width:0">
                <div class="row-between">
                    <div><a href="{{ route('albums.show', $review->album->slug) }}"><strong>{{ $review->album->title }}</strong></a><div class="muted" style="font-size:.88rem">{{ $review->album->artists->pluck('name')->join(', ') }}</div></div>
                    <div class="score"><x-stars :value="$review->rating" :size="15" />{{ number_format($review->rating, 1, ',', '') }}</div>
                </div>
                @if($review->body)<p class="text-2 clamp-3" style="margin-top:8px">{{ $review->body }}</p>@endif
                <div class="review-actions"><span>{{ $review->created_at->format('d/m/Y') }}</span><span><x-icon name="heart" /> {{ $review->likes_count }}</span><span><x-icon name="message" /> {{ $review->comments_count }}</span>
                    <a href="{{ route('albums.show', $review->album->slug) }}#avaliar"><x-icon name="edit" /> Editar</a>
                    <form method="POST" action="{{ route('reviews.destroy', $review) }}" class="inline-form" data-confirm="Sua nota e sua opinião serão removidas." data-confirm-title="Excluir avaliação?">@csrf @method('DELETE')<button type="submit"><x-icon name="trash" /> Excluir</button></form></div>
            </div>
        </div>
    @empty
        <x-empty icon="star" title="Você ainda não avaliou nenhum álbum" text="Busque um álbum, dê uma nota de 0,5 a 5 e conte o que achou."><a class="btn btn-primary" href="{{ route('search') }}">Buscar álbuns</a></x-empty>
    @endforelse
    {{ $reviews->links() }}

    <x-section title="Músicas avaliadas ({{ $trackReviews->total() }})">
        @forelse($trackReviews as $r)
            <div class="media-row panel-flat" style="margin-bottom:8px">
                <a href="{{ route('tracks.show', $r->track->slug) }}"><x-cover :src="$r->track->cover_url" :alt="$r->track->title" :size="120" /></a>
                <div class="grow"><a class="t" href="{{ route('tracks.show', $r->track->slug) }}" style="display:block">{{ $r->track->title }}</a><div class="s">{{ $r->track->artistNames() }}@if($r->track->album) · {{ $r->track->album->title }}@endif</div>@if($r->body)<div class="s" style="white-space:normal">{{ \Illuminate\Support\Str::limit($r->body, 140) }}</div>@endif</div>
                <div class="score"><x-stars :value="$r->rating" :size="13" />{{ number_format($r->rating, 1, ',', '') }}</div>
                <form method="POST" action="{{ route('track_reviews.destroy', $r) }}" class="inline-form" data-confirm="Sua nota e seu comentário serão removidos." data-confirm-title="Excluir avaliação da música?">@csrf @method('DELETE')<button class="icon-btn" type="submit" aria-label="Excluir avaliação da música {{ $r->track->title }}"><x-icon name="trash" /></button></form>
            </div>
        @empty
            <x-empty icon="music" title="Nenhuma música avaliada" text="Abra uma música (pela busca ou pela tracklist de um álbum) para dar uma nota individual." />
        @endforelse
        {{ $trackReviews->links() }}
    </x-section>
</div>
@endsection
