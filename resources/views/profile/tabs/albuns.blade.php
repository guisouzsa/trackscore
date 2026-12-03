@php $views = true; $view = \App\Support\ReviewQuery::view(request()); @endphp
@include('partials.review-filters')
@if($reviews->isEmpty())
    <x-empty icon="disc" title="Nenhum álbum {{ $filter !== 'todas' || request('periodo', 'todo') !== 'todo' ? 'com esse filtro' : 'avaliado ainda' }}" />
@elseif($view === 'grade')
    <div class="shelf is-reveal">
        @foreach($reviews as $r)
            <a class="shelf-item" href="{{ route('albums.show', $r->album->slug) }}" aria-label="{{ $r->album->title }}, {{ $r->album->artistNames() }}, nota {{ number_format($r->rating, 1, ',', '') }}">
                <x-cover :src="$r->album->cover_url" :alt="$r->album->title" :size="300" />
                <span class="cover-hover" aria-hidden="true"><b>{{ number_format($r->rating, 1, ',', '') }}</b><span>Abrir detalhes</span></span>
                <div class="si-title">{{ $r->album->title }}</div><div class="si-sub">{{ $r->album->artistNames() }}</div>
                <div class="si-stars"><x-stars :value="$r->rating" :size="12" /></div>
            </a>
        @endforeach
    </div>
@else
    <ol class="rank-list {{ $view === 'ranking' ? 'is-ranking' : '' }}" @if($view === 'ranking') start="{{ $reviews->firstItem() }}" @endif>
        @foreach($reviews as $r)
            <li><a href="{{ route('albums.show', $r->album->slug) }}">
                @if($view === 'ranking')<span class="rk-n">{{ $reviews->firstItem() + $loop->index }}</span>@endif
                <x-cover :src="$r->album->cover_url" :alt="$r->album->title" :size="120" />
                <span class="rk-main"><b>{{ $r->album->title }}</b><span>{{ $r->album->artistNames() }}@if($r->album->release_year) · {{ $r->album->release_year }}@endif</span>@if($view === 'lista' && $r->body)<span class="rk-text">{{ $r->body }}</span>@endif</span>
                <span class="rk-score"><x-stars :value="$r->rating" :size="13" /><b>{{ number_format($r->rating, 1, ',', '') }}</b><small>{{ $r->created_at->format('d/m/Y') }}</small></span>
            </a></li>
        @endforeach
    </ol>
@endif
{{ $reviews->links() }}
