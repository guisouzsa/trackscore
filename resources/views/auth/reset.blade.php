@extends('layouts.auth')
@section('title', 'Nova senha')
@section('content')
    <h1>Nova senha</h1>
    <p class="text-2" style="margin-bottom:24px">Escolha uma senha com pelo menos 8 caracteres.</p>
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">E-mail</label>
            <input class="input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
            @error('email')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password">Nova senha</label>
            <input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password" required minlength="8">
            @error('password')<span class="error-text" role="alert">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmar senha</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Redefinir senha</button>
    </form>
@endsection
