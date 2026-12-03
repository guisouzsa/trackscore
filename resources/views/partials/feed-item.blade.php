{{-- Item do feed de atividades: $activity (user, subject carregado) --}}
@php $s = $activity->subject; @endphp
@if($s)
<div class="feed-item">
    <a href="{{ route('profile.show', $activity->user->username) }}"><x-avatar :user="$activity->user" /></a>
    <div>
        <div class="line">
            <a class="tap" href="{{ route('profile.show', $activity->user->username) }}"><b>{{ $activity->user->shownName() }}</b></a>
            @switch($activity->type)
                @case('review') avaliou @break
                @case('track_review') avaliou a música @break
                @case('list') criou a lista @break
                @case('favorite') favoritou @break
            @endswitch
            <span class="when">· {{ $activity->created_at->diffForHumans() }}</span>
        </div>
        @if($activity->type === 'review' && $s->album)
            <a class="feed-embed" href="{{ route('albums.show', $s->album->slug) }}#avaliacao-{{ $s->id }}">
                <x-cover :src="$s->album->cover_url" :alt="$s->album->title" :size="250" />
                <div style="min-width:0"><div class="card-title" style="margin:0">{{ $s->album->title }}</div><div class="card-sub">{{ $s->album->artists->pluck('name')->join(', ') }}</div>
                    <div class="card-meta"><x-stars :value="$s->rating" :size="13" /> {{ number_format($s->rating, 1, ',', '') }}</div>
                    @if($s->body)<p class="text-2 clamp-3" style="font-size:.9rem;margin-top:6px">{{ $s->body }}</p>@endif</div>
            </a>
        @elseif($activity->type === 'track_review' && $s->track)
            <a class="feed-embed" href="{{ route('tracks.show', $s->track->slug) }}">
                <x-cover :src="$s->track->cover_url" :alt="$s->track->title" :size="250" />
                <div style="min-width:0"><div class="card-title" style="margin:0">{{ $s->track->title }}</div><div class="card-sub">{{ $s->track->artists->pluck('name')->join(', ') }}</div>
                    <div class="card-meta"><x-stars :value="$s->rating" :size="13" /> {{ number_format($s->rating, 1, ',', '') }}</div></div>
            </a>
        @elseif($activity->type === 'list' && $s->user)
            <a class="feed-embed" href="{{ $s->url() }}"><div style="min-width:0"><div class="card-title" style="margin:0">{{ $s->title }}</div><div class="card-sub">{{ $s->description ? \Illuminate\Support\Str::limit($s->description, 90) : 'Lista de '.$s->user->shownName() }}</div></div></a>
        @elseif($activity->type === 'favorite' && $s->title ?? null)
            <a class="feed-embed" href="{{ route('albums.show', $s->slug) }}">
                <x-cover :src="$s->cover_url" :alt="$s->title" :size="250" />
                <div style="min-width:0"><div class="card-title" style="margin:0">{{ $s->title }}</div><div class="card-sub">{{ $s->artists->pluck('name')->join(', ') }}</div></div>
            </a>
        @endif
    </div>
</div>
@endif
