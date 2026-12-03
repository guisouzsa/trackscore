<div class="search" data-search="{{ route('search.suggest') }}" data-full="{{ route('search') }}" role="search">
    <form class="search-box" action="{{ route('search') }}" method="GET">
        <x-icon name="search" />
        <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Buscar álbuns, artistas, músicas ou usuários…" autocomplete="off"
               aria-label="Buscar no Track Score" aria-expanded="false" aria-controls="suggest-box" maxlength="120">
        <kbd aria-hidden="true">/</kbd>
    </form>
    <div class="suggest" id="suggest-box" role="listbox" data-suggest hidden></div>
</div>
