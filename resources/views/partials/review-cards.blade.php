{{-- Cards de avaliação de álbuns: $reviews (Review com album.artists), $favIds opcional. --}}
@php $favIds = $favIds ?? []; @endphp
<div class="rv-cards">
    @foreach($reviews as $review)
        <a class="rv-card" href="{{ route('albums.show', $review->album->slug) }}#avaliacao-{{ $review->id }}">
            <x-cover :src="$review->album->cover_url" :alt="$review->album->title" :size="250" />
            <div style="min-width:0">
                <div class="rc-title">{{ $review->album->title }}</div>
                <div class="rc-sub">{{ $review->album->artistNames() }}</div>
                <div class="row" style="gap:6px;margin-top:6px"><x-stars :value="$review->rating" :size="14" /><span class="score" style="font-size:.82rem">{{ number_format($review->rating, 1, ',', '') }}</span>@if(in_array($review->album_id, $favIds))<x-icon name="heart" class="rv-fav" width="14" height="14" />@endif</div>
                @if($review->body && ! $review->contains_spoilers)<p class="rc-text">{{ $review->body }}</p>@elseif($review->body)<p class="rc-text muted">Contém spoilers.</p>@endif
                <div class="rc-date">{{ $review->created_at->translatedFormat('j \d\e M \d\e Y') }}</div>
            </div>
        </a>
    @endforeach
</div>
