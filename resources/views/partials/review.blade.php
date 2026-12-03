{{-- Avaliação de álbum com curtidas e comentários. Requer: $review (user, likes, comments_count), opcional $withAlbum --}}
@php
    $me = auth()->user();
    $liked = $me && $review->relationLoaded('likes') && $review->likes->contains('id', $me->id);
@endphp
<article class="review" id="avaliacao-{{ $review->id }}">
    <a href="{{ route('profile.show', $review->user->username) }}" aria-label="Perfil de {{ $review->user->shownName() }}"><x-avatar :user="$review->user" /></a>
    <div>
        <div class="review-head">
            <a href="{{ route('profile.show', $review->user->username) }}"><strong>{{ $review->user->shownName() }}</strong></a>
            <x-stars :value="$review->rating" :size="15" />
            <span class="muted" style="font-size:.85rem">{{ number_format($review->rating, 1, ',', '') }} · {{ $review->created_at->diffForHumans() }}</span>
        </div>
        @if(! empty($withAlbum) && $review->album)
            <div class="muted" style="font-size:.88rem;margin-top:2px">em <a class="link" href="{{ route('albums.show', $review->album->slug) }}">{{ $review->album->title }}</a> — {{ $review->album->artists->pluck('name')->join(', ') }}</div>
        @endif
        @if($review->body)
            @if($review->contains_spoilers)
                <details class="spoiler"><summary>Contém spoilers — mostrar</summary><p class="review-body">{{ $review->body }}</p></details>
            @else
                <p class="review-body">{{ $review->body }}</p>
            @endif
        @endif
        <div class="review-actions">
            @auth
                <form method="POST" action="{{ route('reviews.like', $review) }}" class="inline-form">@csrf
                    <button type="submit" class="{{ $liked ? 'is-on' : '' }}" aria-pressed="{{ $liked ? 'true' : 'false' }}" data-no-loading><x-icon name="heart" fill="{{ $liked ? 'currentColor' : 'none' }}" /> {{ $review->likes_count ?? $review->likes->count() }}</button>
                </form>
            @else
                <a href="{{ route('login') }}"><x-icon name="heart" /> {{ $review->likes_count ?? 0 }}</a>
            @endauth
            <a href="{{ route('albums.show', $review->album->slug ?? $review->album_id) }}#avaliacao-{{ $review->id }}-comentarios"><x-icon name="message" /> {{ $review->comments_count ?? 0 }}</a>
            @auth
                @can('delete', $review)
                    <a href="{{ route('cards.album', $review) }}"><x-icon name="share" /> Card</a>
                    <form method="POST" action="{{ route('reviews.destroy', $review) }}" class="inline-form" data-confirm="Sua avaliação e os comentários dela serão removidos permanentemente. Isso não pode ser desfeito." data-confirm-title="Excluir avaliação?">@csrf @method('DELETE')
                        <button type="submit"><x-icon name="trash" /> Excluir</button>
                    </form>
                @endcan
            @endauth
        </div>
        @if(! empty($withComments))
            <div class="comments" id="avaliacao-{{ $review->id }}-comentarios">
                @foreach($review->comments()->whereNull('parent_id')->with(['user', 'likes', 'replies.user'])->oldest()->get() as $comment)
                    @include('partials.comment', ['comment' => $comment, 'action' => route('reviews.comment', $review), 'owner' => $review->user_id])
                @endforeach
                @auth
                    <form method="POST" action="{{ route('reviews.comment', $review) }}" style="margin-top:10px">@csrf
                        <div class="field" style="margin-bottom:8px"><label class="sr-only" for="c-{{ $review->id }}">Comentar</label>
                            <textarea class="textarea" style="min-height:64px" id="c-{{ $review->id }}" name="body" maxlength="1000" placeholder="Comente esta avaliação…" required></textarea></div>
                        <button class="btn btn-ghost btn-sm" type="submit">Comentar</button>
                    </form>
                @else
                    <p class="muted" style="font-size:.88rem"><a class="link" href="{{ route('login') }}">Entre</a> para comentar.</p>
                @endauth
            </div>
        @endif
    </div>
</article>
