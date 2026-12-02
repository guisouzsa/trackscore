@extends('layouts.app')
@section('title', 'Configurações')
@section('content')
@php $privacy = array_merge(\App\Models\User::PRIVACY_DEFAULTS, $user->privacy ?? []); @endphp
<div class="container page" style="max-width:820px">
    <div class="page-head"><div><p class="eyebrow">Conta</p><h1>Configurações</h1></div><a class="btn btn-ghost" href="{{ route('profile.show', $user->username) }}">Ver meu perfil</a></div>

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="stack" style="gap:var(--s-5)" novalidate>
        @csrf @method('PUT')
        <section class="panel">
            <h3>Perfil</h3>
            <div class="row" style="margin-bottom:var(--s-4);gap:var(--s-5)">
                <x-avatar :user="$user" class="lg" />
                <div class="field" style="margin:0;flex:1;min-width:220px"><label for="avatar">Foto de perfil</label><input class="input" type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp"><span class="hint">JPG, PNG ou WebP, até 2 MB.</span>
                    @error('avatar')<span class="error-text" role="alert">{{ $message }}</span>@enderror
                    @if($user->avatar_url)<label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remover foto atual</label>@endif</div>
            </div>
            <div class="form-row">
                <div class="field"><label for="display_name">Nome</label><input class="input @error('display_name') is-invalid @enderror" id="display_name" name="display_name" value="{{ old('display_name', $user->shownName()) }}" maxlength="60" required>@error('display_name')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="username">Nome de usuário</label><input class="input @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username', $user->username) }}" maxlength="30" required pattern="[a-z0-9_]+"><span class="hint">trackscore.app/u/{{ old('username', $user->username) }}</span>@error('username')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
            </div>
            <div class="field"><label for="bio">Biografia</label><textarea class="textarea" id="bio" name="bio" maxlength="300" placeholder="Conte um pouco sobre o seu gosto musical.">{{ old('bio', $user->bio) }}</textarea>@error('bio')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
        </section>

        <section class="panel">
            <h3>Privacidade</h3>
            <label class="check" style="margin-bottom:var(--s-4)"><input type="checkbox" name="is_private" value="1" @checked(old('is_private', $user->is_private))> <span><strong>Perfil privado</strong><br><span class="hint">Só quem você aprova seguindo de volta vê seu conteúdo. Você some da busca de pessoas.</span></span></label>
            <p class="label" style="margin-bottom:8px">O que aparece publicamente no seu perfil</p>
            <div class="stack" style="gap:10px">
                @foreach(['reviews' => 'Avaliações e músicas avaliadas', 'favorites' => 'Favoritos e destaques', 'lists' => 'Listas públicas', 'stats' => 'Nota média e estatísticas', 'activity' => 'Atividade recente', 'follows' => 'Seguidores e quem eu sigo'] as $key => $label)
                    <label class="check"><input type="checkbox" name="privacy_{{ $key }}" value="1" @checked(old('privacy_'.$key, $privacy[$key]))> {{ $label }}</label>
                @endforeach
            </div>
        </section>
        <div><button class="btn btn-primary" type="submit">Salvar alterações</button></div>
    </form>

    <section class="panel" style="margin-top:var(--s-5)">
        <h3>Senha</h3>
        <form method="POST" action="{{ route('settings.password') }}" novalidate>@csrf @method('PUT')
            <div class="form-row">
                <div class="field"><label for="current_password">Senha atual</label><input class="input @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" autocomplete="current-password" required>@error('current_password')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="password">Nova senha</label><input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>@error('password')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="password_confirmation">Confirmar</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
            </div>
            <button class="btn btn-ghost" type="submit">Alterar senha</button>
        </form>
    </section>

    <section class="panel" style="margin-top:var(--s-5)">
        <h3>Spotify <span class="tag" style="margin-left:8px">opcional</span></h3>
        <p class="text-2" style="font-size:.92rem;margin-bottom:var(--s-4)">Conecte sua conta para ver seus artistas e músicas mais ouvidos nas estatísticas — dados de reprodução reais do Spotify, separados das suas avaliações. O TrackScore funciona normalmente sem isso.</p>
        @if($user->spotifyConnection)
            <form method="POST" action="{{ route('spotify.disconnect') }}" data-confirm="Os tokens guardados serão apagados e as estatísticas do Spotify deixam de aparecer." data-confirm-title="Desconectar Spotify?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Desconectar Spotify</button></form>
        @elseif($spotifyConfigured)
            <a class="btn btn-ghost" href="{{ route('spotify.connect') }}">Conectar com Spotify</a>
        @else
            <div class="alert info"><x-icon name="info" /><span>A integração ainda não foi configurada neste servidor (SPOTIFY_CLIENT_ID, SPOTIFY_CLIENT_SECRET e SPOTIFY_REDIRECT_URI).</span></div>
        @endif
    </section>
</div>
@endsection
