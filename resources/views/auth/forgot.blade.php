@extends('layouts.auth')
@section('title', 'Recuperar senha')
@section('content')
    <h1>Recuperar senha</h1>
    <p class="text-2" style="margin-bottom:24px">Informe seu e-mail e enviaremos um link para criar uma nova senha.</p>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="field">
            <label for="email">E-mail</label>
            <input class="input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <button class="btn btn-primary btn-block" type="submit">Enviar link</button>
    </form>
    <p class="text-2" style="margin-top:24px"><a class="link" href="{{ route('login') }}">← Voltar para o login</a></p>
@endsection
