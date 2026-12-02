{{-- Card para álbuns do catálogo compartilhado (modelo Eloquent) --}}
@props(['album', 'rating' => null, 'count' => null])
@php
    $rating ??= $album->reviews_avg_rating ?? null;
    $count ??= $album->reviews_count ?? null;
@endphp
<a href="{{ route('albums.show', $album->slug) }}" class="card">
    <x-cover :src="$album->cover_url" :alt="$album->title" :size="400">@if($album->release_type !== 'album')<span class="tag">{{ $album->typeLabel() }}</span>@endif</x-cover>
    <div class="card-title">{{ $album->title }}</div>
    <div class="card-sub">{{ $album->artists->pluck('name')->join(', ') }}@if($album->release_year) · {{ $album->release_year }}@endif</div>
    @if($rating)<div class="card-meta"><x-stars :value="$rating" :size="12" /><span>{{ number_format((float) $rating, 1, ',', '') }}@if($count) ({{ $count }})@endif</span></div>@endif
</a>
