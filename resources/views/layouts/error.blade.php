<!doctype html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex">
</head>
<body>
<main class="error-page" id="conteudo">
    <div>
        <a href="{{ url('/') }}" aria-label="Track Score — início"><x-logo :size="34" /></a>
        <div class="code">@yield('code')</div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="row" style="justify-content:center"><a class="btn btn-primary" href="{{ url('/') }}">Voltar ao início</a>@yield('extra')</div>
    </div>
</main>
</body>
</html>
