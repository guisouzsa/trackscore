@include('partials.review-filters')
@if($reviews->isEmpty())
    <x-empty icon="disc" title="Nenhum álbum {{ $filter !== 'todas' ? 'com esse filtro' : 'avaliado ainda' }}" />
@else
    <div class="shelf">
        @foreach($reviews as $r)
            <a class="shelf-item" href="{{ route('albums.show', $r->album->slug) }}">
                <x-cover :src="$r->album->cover_url" :alt="$r->album->title" :size="300" />
                <div class="si-title">{{ $r->album->title }}</div><div class="si-sub">{{ $r->album->artistNames() }}</div>
                <div class="si-stars"><x-stars :value="$r->rating" :size="12" /></div>
            </a>
        @endforeach
    </div>
    {{ $reviews->links() }}
@endif
