@include('partials.review-filters')
@if($trackReviews->isEmpty())
    <x-empty icon="music" title="Nenhuma música {{ $filter !== 'todas' ? 'com esse filtro' : 'avaliada ainda' }}" text="{{ $isMe && $filter === 'todas' ? 'Abra uma música pela busca ou pela tracklist de um álbum para dar uma nota individual.' : '' }}" />
@else
    <div class="rv-list">
        @foreach($trackReviews as $r)
            <a class="rv-row" href="{{ route('tracks.show', $r->track->slug) }}" style="grid-template-columns:56px minmax(0,1.4fr) auto minmax(0,1.4fr) 84px">
                <x-cover :src="$r->track->cover_url" :alt="$r->track->title" :size="120" />
                <div class="rv-main" style="min-width:0"><span class="rv-title">{{ $r->track->title }}</span><span class="rv-sub">{{ $r->track->artistNames() }}@if($r->track->album) · {{ $r->track->album->title }}@endif</span></div>
                <div class="rv-stars"><x-stars :value="$r->rating" :size="14" /><span class="score" style="font-size:.82rem">{{ number_format($r->rating, 1, ',', '') }}</span>@if(in_array($r->track_id, $favTrackIds))<x-icon name="heart" class="rv-fav" />@endif</div>
                <div class="rv-text">{{ $r->body }}</div>
                <div class="rv-date">{{ $r->created_at->format('d/m/Y') }}</div>
            </a>
        @endforeach
    </div>
    {{ $trackReviews->links() }}
@endif
