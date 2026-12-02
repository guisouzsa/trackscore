<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#04070b">
    <title>@yield('title') · TrackScore</title>
    <link rel="icon" href="{{ asset('assets/trackscore/icons/logo.png') }}">
    <link rel="stylesheet" href="https://use.typekit.net/ysp4tri.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth">
    <aside class="auth-side" aria-hidden="false">
        <a href="{{ route('home') }}" class="brand"><img src="{{ asset('assets/trackscore/icons/logo.png') }}" alt="" width="40" height="40"><span>TRACK<b style="color:#fff">SCORE</b></span></a>
        <div>
            <h2>Your music, your history, your perspective.</h2>
            <p>Avalie álbuns e músicas, monte listas, siga quem curte o mesmo som e construa o seu diário musical.</p>
        </div>
        <small style="color:var(--ice);opacity:.7">Catálogo compartilhado entre todos os usuários.</small>
    </aside>
    <main class="auth-main" id="conteudo">
        <div class="auth-card">
            <a href="{{ route('home') }}" class="brand"><img src="{{ asset('assets/trackscore/icons/logo.png') }}" alt="" width="34" height="34"><span>TRACK<b>SCORE</b></span></a>
            @if(session('status'))<div class="alert info" role="status" style="margin-bottom:16px"><x-icon name="info" /><span>{{ session('status') }}</span></div>@endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
