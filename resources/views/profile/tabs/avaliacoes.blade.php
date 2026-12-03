@include('partials.review-filters')
@if($reviews->isEmpty())
    <x-empty icon="star" title="Nenhuma avaliação {{ $filter !== 'todas' ? 'com esse filtro' : 'ainda' }}" text="{{ $isMe && $filter === 'todas' ? 'Busque um álbum e dê uma nota de 0,5 a 5, com ou sem comentário.' : '' }}">@if($isMe && $filter === 'todas')<a class="btn btn-primary" href="{{ route('search') }}">Buscar álbuns</a>@endif</x-empty>
@else
    <p class="muted" style="margin-bottom:var(--s-3);font-size:.86rem">{{ $reviews->total() }} {{ $reviews->total() == 1 ? 'avaliação' : 'avaliações' }}</p>
    @include('partials.review-cards', ['reviews' => $reviews, 'favIds' => $favIds])
    {{ $reviews->links() }}
@endif
