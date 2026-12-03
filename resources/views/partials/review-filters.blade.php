{{-- Filtros e ordenação das listas de avaliações. Requer $order e $filter. --}}
@php
    $url = fn (array $over) => request()->url().'?'.http_build_query(array_merge(request()->except('page'), $over));
@endphp
<div class="filter-bar">
    <div class="chips" role="group" aria-label="Filtrar avaliações">
        @foreach(\App\Support\ReviewQuery::FILTERS as $key => $label)
            <a class="chip" href="{{ $url(['filtro' => $key]) }}" aria-current="{{ $filter === $key ? 'true' : 'false' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ request()->url() }}" class="row" style="gap:8px">
        @foreach(request()->except(['page', 'ordem']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <label class="sr-only" for="ordem">Ordenar por</label>
        <select class="select select-sm" id="ordem" name="ordem" data-autosubmit>
            @foreach(\App\Support\ReviewQuery::ORDERS as $key => $label)<option value="{{ $key }}" @selected($order === $key)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-ghost btn-sm" type="submit">Aplicar</button></noscript>
    </form>
</div>
