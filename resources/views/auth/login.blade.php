@extends('layouts.auth')
@section('title', 'Entrar')
@section('content')
    <h1>Entrar</h1>
    <p class="text-2" style="margin-bottom:24px">Bem-vindo de volta. Continue de onde parou.</p>
    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf
        <div class="field">
            <label for="email">E-mail</label>
            <input class="input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password">Senha</label>
            <input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="current-password" required>
            @error('password')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="row-between" style="margin-bottom:20px">
            <label class="check"><input type="checkbox" name="remember" value="1"> Manter conectado</label>
            <a class="link" href="{{ route('password.request') }}">Esqueci a senha</a>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Entrar</button>
    </form>
    <p class="text-2" style="margin-top:24px">Não tem conta? <a class="link" href="{{ route('register') }}">Cadastre-se</a></p>
@endsection
