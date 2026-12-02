@extends('layouts.auth')
@section('title', 'Criar conta')
@section('content')
    <h1>Criar conta</h1>
    <p class="text-2" style="margin-bottom:24px">Em poucos segundos você começa a montar sua história musical.</p>
    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf
        <div class="field">
            <label for="name">Nome</label>
            <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus maxlength="100">
            @error('name')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="email">E-mail</label>
            <input class="input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            @error('email')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password">Senha</label>
            <input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password" required minlength="6">
            <span class="hint">Mínimo de 6 caracteres.</span>
            @error('password')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <button class="btn btn-primary btn-block" type="submit">Criar conta</button>
    </form>
    <p class="text-2" style="margin-top:24px">Já tem conta? <a class="link" href="{{ route('login') }}">Entrar</a></p>
@endsection
