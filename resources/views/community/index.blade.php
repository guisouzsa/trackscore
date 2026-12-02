@extends('layouts.app')
@section('title', 'Comunidade')
@section('content')
<div class="container page">
    <div class="page-head"><div><p class="eyebrow">Comunidade</p><h1>O que as pessoas estão ouvindo</h1><p class="lead">Avaliações recentes, álbuns mais comentados e gente com gosto parecido para seguir.</p></div></div>
    <div class="layout-side">
        <div>
            <h2 style="font-size:1.3rem;margin-bottom:var(--s-4)">Avaliações recentes</h2>
            @forelse($reviews as $review)
                @include('partials.review', ['review' => $review, 'withAlbum' => true])
            @empty
                <x-empty icon="star" title="Nenhuma avaliação ainda" text="Seja o primeiro a avaliar."><a class="btn btn-primary" href="{{ route('search') }}">Buscar um álbum</a></x-empty>
            @endforelse
            {{ $reviews->links() }}
        </div>
        <aside class="stack" style="gap:var(--s-5)">
            @if($popular->isNotEmpty())
                <div class="panel"><h3>Álbuns mais avaliados</h3><div class="stack" style="gap:8px">@foreach($popular as $a)
                    <a class="media-row" style="padding:6px 0" href="{{ route('albums.show', $a->slug) }}"><x-cover :src="$a->cover_url" :alt="$a->title" :size="120" style="width:46px" /><div class="grow"><div class="t">{{ $a->title }}</div><div class="s">{{ $a->reviews_count }} avaliações @if($a->reviews_avg_rating) · ★ {{ number_format($a->reviews_avg_rating, 1, ',', '') }}@endif</div></div></a>@endforeach</div></div>
            @endif
            @if($people->isNotEmpty())
                <div class="panel"><h3>Pessoas</h3><div class="stack" style="gap:8px">@foreach($people as $p)
                    <a class="media-row" style="padding:6px 0" href="{{ route('profile.show', $p->username) }}"><x-avatar :user="$p" /><div class="grow"><div class="t">{{ $p->shownName() }}</div><div class="s">{{ $p->reviews_count }} avaliações · {{ $p->followers_count }} seguidores</div></div></a>@endforeach</div></div>
            @endif
        </aside>
    </div>
</div>
@endsection
