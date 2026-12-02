<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="@yield('description', 'TrackScore — your music, your history, your perspective. Descubra, avalie e organize sua vida musical.')">
    <meta name="theme-color" content="#04070b">
    <title>@hasSection('title')@yield('title') · TrackScore @else TrackScore — Your music, your history, your perspective @endif</title>
    <link rel="icon" href="{{ asset('assets/trackscore/icons/logo.png') }}">
    <link rel="preconnect" href="https://use.typekit.net" crossorigin>
    <link rel="stylesheet" href="https://use.typekit.net/ysp4tri.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $me = auth()->user();
    $unread = $me ? $me->unreadNotifications()->count() : 0;
    $is = fn (...$names) => request()->routeIs(...$names) ? 'page' : 'false';
@endphp
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

<header class="app-header">
    <div class="container">
        <a class="brand" href="{{ route('home') }}" aria-label="TrackScore — início">
            <img src="{{ asset('assets/trackscore/icons/logo.png') }}" alt="" width="34" height="34"><span>TRACK<b>SCORE</b></span>
        </a>

        <nav class="main-nav" aria-label="Principal">
            <a href="{{ route('home') }}" aria-current="{{ $is('home') }}">Início</a>
            <a href="{{ route('discover') }}" aria-current="{{ $is('discover') }}">Descobrir</a>
            @auth<a href="{{ route('library.index') }}" aria-current="{{ $is('library.*') }}">Biblioteca</a>@endauth
            <a href="{{ route('lists.index') }}" aria-current="{{ $is('lists.*') }}">Listas</a>
            <a href="{{ route('community') }}" aria-current="{{ $is('community') }}">Comunidade</a>
        </nav>

        <div class="search" data-search="{{ route('search.suggest') }}" data-full="{{ route('search') }}" role="search">
            <form class="search-box" action="{{ route('search') }}" method="GET">
                <x-icon name="search" />
                <input type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="Artistas, álbuns, músicas, pessoas…" autocomplete="off"
                       aria-label="Buscar no TrackScore" aria-expanded="false" aria-controls="suggest-box" maxlength="120">
                <kbd aria-hidden="true">/</kbd>
            </form>
            <div class="suggest" id="suggest-box" role="listbox" data-suggest hidden></div>
        </div>

        <div class="header-actions">
            @auth
                <a class="icon-btn hide-sm" href="{{ route('notifications.index') }}" aria-label="Notificações{{ $unread ? ' ('.$unread.' novas)' : '' }}">
                    <x-icon name="bell" />@if($unread)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </a>
                <a class="btn btn-primary btn-sm hide-sm" href="{{ route('search') }}"><x-icon name="plus" /> Avaliar</a>
                <div class="menu" data-menu>
                    <button class="icon-btn" type="button" data-menu-btn aria-expanded="false" aria-haspopup="true" aria-label="Menu da conta"><x-avatar :user="$me" class="sm" /></button>
                    <div class="menu-panel" data-menu-panel hidden>
                        <a href="{{ route('profile') }}"><x-icon name="user" /> Meu perfil</a>
                        <a href="{{ route('reviews.index') }}"><x-icon name="star" /> Minhas avaliações</a>
                        <a href="{{ route('library.index', ['aba' => 'favoritos']) }}"><x-icon name="heart" /> Favoritos</a>
                        <a href="{{ route('stats.index') }}"><x-icon name="chart" /> Estatísticas</a>
                        <a href="{{ route('notifications.index') }}"><x-icon name="bell" /> Notificações{{ $unread ? ' ('.$unread.')' : '' }}</a>
                        <a href="{{ route('settings.edit') }}"><x-icon name="settings" /> Configurações</a>
                        <hr>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" /> Sair</button></form>
                    </div>
                </div>
            @else
                <a class="btn btn-ghost btn-sm hide-sm" href="{{ route('login') }}">Entrar</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Criar conta</a>
            @endauth
        </div>
    </div>
</header>

<div class="toasts" aria-live="polite" role="status">
    @if(session('status'))<div class="toast ok"><x-icon name="check" /><span>{{ session('status') }}</span><button type="button" aria-label="Fechar">×</button></div>@endif
    @if(session('error'))<div class="toast err" role="alert"><x-icon name="alert" /><span>{{ session('error') }}</span><button type="button" aria-label="Fechar">×</button></div>@endif
    @if($errors->any() && ! request()->routeIs('login', 'register', 'password.*'))<div class="toast err" role="alert"><x-icon name="alert" /><span>{{ $errors->first() }}</span><button type="button" aria-label="Fechar">×</button></div>@endif
</div>

<main id="conteudo" tabindex="-1">
    @yield('content')
</main>

<footer class="app-footer">
    <div class="container">
        <span><strong>TrackScore</strong> · Your music, your history, your perspective.</span>
        <nav aria-label="Rodapé">
            <a href="{{ route('discover') }}">Descobrir</a>
            <a href="{{ route('community') }}">Comunidade</a>
            <a href="{{ route('lists.index') }}">Listas</a>
        </nav>
    </div>
</footer>

<nav class="bottom-nav" aria-label="Navegação móvel">
    <a href="{{ route('home') }}" aria-current="{{ $is('home') }}"><x-icon name="home" />Início</a>
    <a href="{{ route('discover') }}" aria-current="{{ $is('discover') }}"><x-icon name="compass" />Descobrir</a>
    <a href="{{ route('search') }}" aria-current="{{ $is('search') }}"><x-icon name="search" />Buscar</a>
    @auth
        <a href="{{ route('library.index') }}" aria-current="{{ $is('library.*', 'reviews.index') }}"><x-icon name="library" />Biblioteca</a>
        <a href="{{ route('profile') }}" aria-current="{{ $is('profile.*', 'profile', 'settings.*', 'stats.*', 'notifications.*') }}"><x-icon name="user" />Perfil</a>
    @else
        <a href="{{ route('community') }}" aria-current="{{ $is('community') }}"><x-icon name="users" />Comunidade</a>
        <a href="{{ route('login') }}"><x-icon name="user" />Entrar</a>
    @endauth
</nav>

<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title">
    <h3 id="confirm-title" data-confirm-title>Tem certeza?</h3>
    <p class="text-2" data-confirm-text></p>
    <div class="actions">
        <button type="button" class="btn btn-ghost" data-confirm-no>Cancelar</button>
        <button type="button" class="btn btn-danger" data-confirm-yes>Confirmar</button>
    </div>
</dialog>
</body>
</html>
