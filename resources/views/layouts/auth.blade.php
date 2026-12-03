<!doctype html>
<html lang="pt-BR">
<head>
    @include('partials.head')
</head>
<body>
<div class="nav-progress" aria-hidden="true"></div>
<div class="auth">
    <aside class="auth-side">
        <a href="{{ route('home') }}" class="brand" aria-label="Track Score — início"><x-logo :white="true" :size="34" /></a>
        <div>
            <h2>Your music, your history, your perspective.</h2>
            <p>Avalie álbuns e músicas, monte a sua biblioteca, siga quem curte o mesmo som e construa o seu diário musical.</p>
        </div>
        <small style="color:var(--text-2)">Um catálogo compartilhado, perfis públicos e notas de 0 a 5.</small>
    </aside>
    <main class="auth-main" id="conteudo">
        <div class="auth-card">
            <a href="{{ route('home') }}" class="brand" aria-label="Track Score — início"><x-logo :size="30" /></a>
            @if(session('status'))<div class="alert info" role="status" style="margin-bottom:16px"><x-icon name="info" /><span>{{ session('status') }}</span></div>@endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
