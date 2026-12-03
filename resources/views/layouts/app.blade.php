<!doctype html>
<html lang="pt-BR">
<head>
    @include('partials.head')
</head>
@php
    $me = auth()->user();
    $is = fn (...$names) => request()->routeIs(...$names) ? 'page' : 'false';
    // Aba do perfil próprio atualmente aberta (para destacar Meu perfil / Biblioteca / Favoritos na navegação).
    $myTab = $me && request()->routeIs('profile.show', 'profile.tab') && request()->route('user')?->is($me) ? (request()->route('tab') ?? 'visao-geral') : null;
    $tabNow = fn (...$tabs) => $myTab && in_array($myTab, $tabs, true) ? 'page' : 'false';
@endphp
<body class="{{ $me ? 'has-nav' : 'is-guest' }}">
<div class="nav-progress" aria-hidden="true"></div>
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

@auth
<div class="shell">
    <header class="topbar">
        <a class="brand" href="{{ route('home') }}" aria-label="Track Score — início"><x-logo :size="28" /></a>
        <nav class="top-nav" aria-label="Principal">
            <a href="{{ route('home') }}" aria-current="{{ $is('home') }}">Início</a>
            <a href="{{ route('discover') }}" aria-current="{{ $is('discover', 'search') }}">Explorar</a>
            <a href="{{ $me->profileUrl('biblioteca') }}" aria-current="{{ $tabNow('biblioteca', 'avaliacoes') }}">Biblioteca</a>
            <a href="{{ route('collages.index') }}" aria-current="{{ $is('collages.*') }}">Colagens</a>
            <a href="{{ route('community') }}" aria-current="{{ $is('community') }}">Comunidade</a>
            <a href="{{ route('spotify.index') }}" aria-current="{{ $is('spotify.*') }}">Spotify</a>
        </nav>
        @include('partials.search')
        <div class="header-actions">
            @include('partials.notification-center')
            <a class="btn btn-primary btn-sm hide-sm" href="{{ route('search') }}"><x-icon name="plus" /> Avaliar</a>
            <div class="menu" data-menu>
                <button class="icon-btn" type="button" data-menu-btn aria-expanded="false" aria-haspopup="true" aria-label="Menu da conta"><x-avatar :user="$me" class="sm" /></button>
                <div class="menu-panel" data-menu-panel hidden>
                    <div class="menu-user"><strong>{{ $me->shownName() }}</strong>{{ '@'.$me->username }}</div>
                    <a href="{{ route('profile') }}"><x-icon name="user" /> Meu perfil</a>
                    <a href="{{ $me->profileUrl('favoritos') }}"><x-icon name="heart" /> Favoritos</a>
                    <a href="{{ route('lists.index') }}"><x-icon name="list" /> Listas</a>
                    <a href="{{ route('collages.index') }}"><x-icon name="disc" /> Colagens</a>
                    <a href="{{ route('stats.index') }}"><x-icon name="chart" /> Estatísticas</a>
                    <a href="{{ route('spotify.index') }}"><x-icon name="headphones" /> Spotify</a>
                    <a href="{{ route('settings.edit') }}"><x-icon name="settings" /> Configurações</a>
                    <hr>
                    <form method="POST" action="{{ route('logout') }}" data-confirm="Você precisará entrar novamente para avaliar e acompanhar sua biblioteca." data-confirm-title="Sair da conta?" data-confirm-action="Sair">@csrf<button type="submit"><x-icon name="logout" /> Sair</button></form>
                </div>
            </div>
        </div>
    </header>
    <main id="conteudo" tabindex="-1">@yield('content')</main>
</div>
@else
<header class="app-header">
    <div class="container">
        <a class="brand" href="{{ route('home') }}" aria-label="Track Score — início"><x-logo :size="28" /></a>
        <nav class="main-nav" aria-label="Principal">
            <a href="{{ route('home') }}" aria-current="{{ $is('home') }}">Início</a>
            <a href="{{ route('discover') }}" aria-current="{{ $is('discover') }}">Descobrir</a>
            <a href="{{ route('lists.index') }}" aria-current="{{ $is('lists.*') }}">Listas</a>
            <a href="{{ route('community') }}" aria-current="{{ $is('community') }}">Comunidade</a>
        </nav>
        @include('partials.search')
        <div class="header-actions">
            <a class="btn btn-ghost btn-sm hide-sm" href="{{ route('login') }}">Entrar</a>
            <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Criar conta</a>
        </div>
    </div>
</header>
<main id="conteudo" tabindex="-1">@yield('content')</main>
<footer class="app-footer">
    <div class="container">
        <span class="row" style="gap:14px"><x-logo :size="22" /><span class="tagline">Your music, your history, your perspective.</span></span>
        <nav aria-label="Rodapé">
            <a href="{{ route('discover') }}">Descobrir</a>
            <a href="{{ route('community') }}">Comunidade</a>
            <a href="{{ route('lists.index') }}">Listas</a>
            <a href="{{ route('search') }}">Buscar</a>
        </nav>
    </div>
</footer>
@endauth

@include('partials.flash')

<nav class="bottom-nav" aria-label="Navegação móvel">
    <a href="{{ route('home') }}" aria-current="{{ $is('home') }}"><x-icon name="home" />Início</a>
    <a href="{{ route('discover') }}" aria-current="{{ $is('discover', 'search') }}"><x-icon name="compass" />Explorar</a>
    @auth
        <a href="{{ $me->profileUrl('biblioteca') }}" aria-current="{{ $tabNow('biblioteca', 'avaliacoes', 'favoritos') }}"><x-icon name="library" />Biblioteca</a>
        <button type="button" data-notif-trigger aria-haspopup="dialog" aria-controls="notif-panel"><x-icon name="bell" />Avisos<span class="nav-badge" data-notif-badge-nav hidden></span></button>
        <a href="{{ route('profile') }}" aria-current="{{ $tabNow('visao-geral', 'albuns', 'musicas', 'artistas', 'listas', 'estatisticas', 'sobre') !== 'false' || $is('settings.*', 'stats.*', 'spotify.*', 'lists.*') !== 'false' ? 'page' : 'false' }}"><x-icon name="user" />Perfil</a>
    @else
        <a href="{{ route('search') }}" aria-current="{{ $is('search') }}"><x-icon name="search" />Buscar</a>
        <a href="{{ route('community') }}" aria-current="{{ $is('community') }}"><x-icon name="users" />Comunidade</a>
        <a href="{{ route('login') }}" aria-current="{{ $is('login', 'register') }}"><x-icon name="user" />Entrar</a>
    @endauth
</nav>

@include('partials.confirm-dialog')
@include('partials.unsaved-dialog')
</body>
</html>
