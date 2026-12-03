@php
    $statuses = \App\Models\LibraryEntry::STATUSES;
    $total = $libCounts->sum();
    $url = fn (array $over) => request()->url().'?'.http_build_query(array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== ''));
    $sorts = ['recentes' => 'Adicionados recentemente', 'titulo' => 'Título (A–Z)', 'artista' => 'Artista (A–Z)', 'nota' => 'Maior nota', 'ano' => 'Ano de lançamento'];
@endphp
<nav class="status-tabs" aria-label="Estantes">
    <a class="chip" href="{{ $url(['status' => null]) }}" aria-current="{{ ! $statusOk ? 'true' : 'false' }}">Todos ({{ $total }})</a>
    @foreach($statuses as $k => $label)<a class="chip" href="{{ $url(['status' => $k]) }}" aria-current="{{ $statusOk === $k ? 'true' : 'false' }}">{{ $label }} ({{ $libCounts[$k] ?? 0 }})</a>@endforeach
    <a class="chip" href="{{ route('profile.tab', [$user->username, 'favoritos']) }}">Favoritos ({{ $favCount }})</a>
</nav>
<form class="shelf-toolbar" method="GET" action="{{ request()->url() }}">
    @if($statusOk)<input type="hidden" name="status" value="{{ $statusOk }}">@endif
    <label class="sr-only" for="lib-q">Buscar na biblioteca</label>
    <input class="input" style="max-width:260px;height:36px" id="lib-q" type="search" name="q" value="{{ $term }}" placeholder="Buscar por título…">
    <div class="row" style="gap:8px">
        <label class="sr-only" for="lib-ordem">Ordenar por</label>
        <select class="select select-sm" id="lib-ordem" name="ordem" data-autosubmit>@foreach($sorts as $k => $l)<option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>@endforeach</select>
        <button class="btn btn-ghost btn-sm" type="submit">Buscar</button>
    </div>
</form>
@if($entries->isEmpty())
    <x-empty icon="library" title="{{ $term || $statusOk ? 'Nada encontrado' : 'A estante está vazia' }}" text="{{ $isMe && ! $term && ! $statusOk ? 'Abra um álbum e use o botão Biblioteca. Ao avaliar, o álbum entra aqui como ouvido.' : '' }}">@if($isMe)<a class="btn btn-primary" href="{{ route('search') }}">Buscar álbuns</a>@endif</x-empty>
@else
    <div class="shelf">
        @foreach($entries as $e)
            <a class="shelf-item" href="{{ route('albums.show', $e->album->slug) }}" title="{{ $e->album->title }} — {{ $e->album->artistNames() }}">
                <x-cover :src="$e->album->cover_url" :alt="$e->album->title" :size="300" />
                <span class="ribbon {{ $e->status }}">{{ $statuses[$e->status] }}</span>
                @if(in_array($e->album_id, $favIds))<span class="fav-mark" title="Favorito"><x-icon name="heart" /></span>@endif
                <div class="si-title">{{ $e->album->title }}</div><div class="si-sub">{{ $e->album->artistNames() }}</div>
                @if($e->my_rating)<div class="si-stars"><x-stars :value="$e->my_rating" :size="12" /></div>@endif
            </a>
        @endforeach
    </div>
    {{ $entries->links() }}
@endif
