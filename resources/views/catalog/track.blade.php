@extends('layouts.app')
@section('title', $track->title.' — '.$track->artistNames())
@section('content')
<div class="container">
    <header class="detail-head">
        <x-cover :src="$track->cover_url ?: $track->album?->cover_url" :alt="'Capa de '.$track->title" :size="600" :eager="true" />
        <div>
            <p class="eyebrow">Música</p>
            <h1>{{ $track->title }}</h1>
            <p class="by">@foreach($track->artists as $a)<a class="link" href="{{ route('artists.show', $a->slug) }}">{{ $a->name }}</a>@if(! $loop->last), @endif @endforeach</p>
            <div class="meta-line">
                @if($track->album)<span>no álbum <a class="link" href="{{ route('albums.show', $track->album->slug) }}">{{ $track->album->title }}</a></span>@endif
                @if($track->track_number)<span>Faixa {{ $track->track_number }}</span>@endif
                @if($track->durationLabel())<span>{{ $track->durationLabel() }}</span>@endif
                @if($track->album?->release_year)<span>{{ $track->album->release_year }}</span>@endif
                @if($track->isrc)<span>ISRC {{ $track->isrc }}</span>@endif
            </div>
            <div class="row" style="margin-top:var(--s-4)">
                @if($average)<div class="score"><span class="score-big">{{ number_format($average, 1, ',', '') }}</span><span><x-stars :value="$average" :size="18" /><br><small>{{ $count }} avaliações</small></span></div>
                @elseif($count)<span class="muted">{{ $count }} avaliação — poucas para uma média</span>
                @else<span class="muted">Ainda sem avaliações desta música.</span>@endif
            </div>
            <div class="actions-row">
                @auth
                    <a class="btn btn-primary" href="#avaliar"><x-icon name="star" /> {{ $myReview ? 'Editar minha avaliação' : 'Avaliar' }}</a>
                    <form method="POST" action="{{ route('favorites.track', $track) }}" class="inline-form">@csrf
                        <button class="btn btn-ghost {{ $isFavorite ? 'is-active' : '' }}" type="submit" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"><x-icon name="heart" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" /> {{ $isFavorite ? 'Favorita' : 'Favoritar' }}</button></form>
                    @if($userLists->isNotEmpty())
                        <div class="menu" data-menu>
                            <button class="btn btn-ghost" type="button" data-menu-btn aria-expanded="false" aria-haspopup="true"><x-icon name="list" /> Adicionar à lista</button>
                            <div class="menu-panel" data-menu-panel hidden>@foreach($userLists as $l)<form method="POST" action="{{ route('lists.items.add', $l) }}">@csrf<input type="hidden" name="type" value="track"><input type="hidden" name="slug" value="{{ $track->slug }}"><button type="submit">{{ $l->title }}</button></form>@endforeach</div>
                        </div>
                    @endif
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Entrar para avaliar</a>
                @endauth
                @if($track->album)<a class="btn btn-ghost" href="{{ route('albums.show', $track->album->slug) }}"><x-icon name="disc" /> Ver álbum</a>@endif
                <button class="btn btn-ghost" type="button" data-share="{{ route('tracks.show', $track->slug) }}"><x-icon name="share" /> Compartilhar</button>
            </div>
        </div>
    </header>

    @if($track->preview_url)
        <section><div class="panel" style="max-width:520px"><p class="label" style="margin-bottom:8px">Prévia de 30s (Deezer)</p><audio controls preload="none" src="{{ $track->preview_url }}" style="width:100%"></audio></div></section>
    @endif

    <div class="layout-side">
        <div>
            <section class="section" id="avaliar" style="margin-top:var(--s-5)">
                <div class="section-head"><h2>{{ $myReview ? 'Sua avaliação' : 'Avaliar esta música' }}</h2></div>
                @auth
                    <form method="POST" action="{{ route('track_reviews.store', $track) }}" class="panel" data-guard="Avaliação da música" data-draft>@csrf
                        <div class="field"><span class="label">Sua nota</span><x-rating-input :value="old('rating', $myReview?->rating)" />@error('rating')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="comentario">Comentário <span class="muted">(opcional)</span></label><textarea class="textarea" id="comentario" name="comentario" maxlength="2000">{{ old('comentario', $myReview?->body) }}</textarea>@error('comentario')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <button class="btn btn-primary" type="submit">{{ $myReview ? 'Salvar alterações' : 'Publicar avaliação' }}</button>
                        @if($albumReview)<span class="muted" style="margin-left:12px;font-size:.88rem">Sua nota do álbum: ★ {{ number_format($albumReview->rating, 1, ',', '') }} — a nota da música é independente.</span>@endif
                    </form>
                    @if($myReview)
                        <a class="btn btn-ghost btn-sm" style="margin-top:var(--s-3)" href="{{ route('cards.track', $myReview) }}"><x-icon name="share" /> Criar card</a>
                        <form method="POST" action="{{ route('track_reviews.destroy', $myReview) }}" style="margin-top:var(--s-3)" data-confirm="Sua nota e seu comentário sobre esta música serão removidos permanentemente. Isso não pode ser desfeito." data-confirm-title="Excluir avaliação da música?">@csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash" /> Excluir</button></form>
                    @endif
                @else
                    <x-empty icon="user" title="Entre para avaliar"><a class="btn btn-primary" href="{{ route('login') }}">Entrar</a></x-empty>
                @endauth
            </section>

            <section class="section">
                <div class="section-head"><h2>Avaliações</h2></div>
                @forelse($reviews as $r)
                    <article class="review"><a href="{{ route('profile.show', $r->user->username) }}"><x-avatar :user="$r->user" /></a>
                        <div><div class="review-head"><a href="{{ route('profile.show', $r->user->username) }}"><strong>{{ $r->user->shownName() }}</strong></a><x-stars :value="$r->rating" :size="15" /><span class="muted" style="font-size:.85rem">{{ number_format($r->rating, 1, ',', '') }} · {{ $r->created_at->diffForHumans() }}</span></div>
                        @if($r->body)<p class="review-body">{{ $r->body }}</p>@endif</div></article>
                @empty
                    <x-empty icon="star" title="Nenhuma avaliação desta música" />
                @endforelse
                {{ $reviews->links() }}
            </section>
        </div>
        <aside class="stack" style="gap:var(--s-5)">
            @if($lists->isNotEmpty())<div class="panel"><h3>Em listas</h3><div class="stack" style="gap:8px">@foreach($lists as $l)<a class="link" href="{{ $l->url() }}">{{ $l->title }} <span class="muted">· {{ '@'.$l->user->username }}</span></a>@endforeach</div></div>@endif
            @if($track->externalIdentifiers->whereNotNull('url')->isNotEmpty())
                <div class="panel"><h3>Fontes</h3><div class="chips">@foreach($track->externalIdentifiers as $e)@if($e->url)<a class="chip" href="{{ $e->url }}" target="_blank" rel="noopener noreferrer">{{ ucfirst($e->source) }}</a>@endif @endforeach</div></div>
            @endif
        </aside>
    </div>
</div>
@endsection
