{{-- Filtros, período, ordenação e modo de visualização das listas de avaliações. Requer $order e $filter; $views = true habilita grade/lista/ranking. --}}
@php
    $url = fn (array $over) => request()->url().'?'.http_build_query(array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== ''));
    $period = \App\Support\ReviewQuery::period(request());
    $view = \App\Support\ReviewQuery::view(request());
    [$from, $to] = \App\Support\ReviewQuery::range(request());
@endphp
<div class="filter-bar">
    <div class="chips" role="group" aria-label="Filtrar avaliações">
        @foreach(\App\Support\ReviewQuery::FILTERS as $key => $label)
            <a class="chip" href="{{ $url(['filtro' => $key]) }}" aria-current="{{ $filter === $key ? 'true' : 'false' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" action="{{ request()->url() }}" class="filter-form" data-filter-form>
        @foreach(request()->except(['page', 'ordem', 'periodo', 'de', 'ate']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <label class="sr-only" for="periodo">Período</label>
        <select class="select select-sm" id="periodo" name="periodo" data-autosubmit data-period>
            @foreach(\App\Support\ReviewQuery::PERIODS as $key => $label)<option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>@endforeach
        </select>
        <span class="range-fields" data-range @unless($period === 'custom') hidden @endunless>
            <label class="sr-only" for="de">De</label><input class="input select-sm" type="date" id="de" name="de" value="{{ $from }}">
            <label class="sr-only" for="ate">Até</label><input class="input select-sm" type="date" id="ate" name="ate" value="{{ $to }}">
            <button class="btn btn-ghost btn-sm" type="submit">Aplicar</button>
        </span>
        <label class="sr-only" for="ordem">Ordenar por</label>
        <select class="select select-sm" id="ordem" name="ordem" data-autosubmit>
            @foreach(\App\Support\ReviewQuery::ORDERS as $key => $label)<option value="{{ $key }}" @selected(($view === 'ranking' && ! request('ordem') ? 'melhores' : $order) === $key)>{{ $label }}</option>@endforeach
        </select>
        <noscript><button class="btn btn-ghost btn-sm" type="submit">Aplicar</button></noscript>
    </form>
    @if(! empty($views))
        <div class="view-toggle" role="group" aria-label="Modo de visualização">
            @foreach(\App\Support\ReviewQuery::VIEWS as $key => $label)
                <a href="{{ $url(['vista' => $key]) }}" aria-pressed="{{ $view === $key ? 'true' : 'false' }}" @if($view === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    @endif
</div>
@if($period !== 'todo')<p class="hint" style="margin:-8px 0 var(--s-4)">Período considera a data em que a avaliação foi feita no Track Score, não data de escuta.</p>@endif
