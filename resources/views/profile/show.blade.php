@extends('layouts.app')
@section('title', $user->shownName().' (@'.$user->username.')')
@section('description', $user->bio ?: 'Perfil de '.$user->shownName().' no Track Score.')
@section('content')
@php
    $nf = fn ($n) => number_format($n, 0, ',', '.');
    $tabUrl = fn ($t) => $t === 'visao-geral' ? route('profile.show', $user->username) : route('profile.tab', [$user->username, $t]);
@endphp
<div class="profile-wrap" @if($user->accentHex()) style="--blue:{{ $user->accentHex() }};--accent-user:{{ $user->accentHex() }}" @endif>
<div class="profile-main">
    <section class="profile-card" aria-label="Perfil de {{ $user->shownName() }}">
        @if($user->banner_url)<div class="profile-banner" style="background-image:url('{{ $user->banner_url }}');background-position:center {{ (int) $user->banner_position }}%" role="img" aria-label="Banner do perfil"></div>
        @else<div class="profile-banner is-default" aria-hidden="true"></div>@endif
        <div class="profile-top">
            <x-avatar :user="$user" class="lg" />
            <div class="profile-id">
                <h1>{{ $user->shownName() }}</h1>
                <p class="handle">{{ '@'.$user->username }}@if($user->is_private) · <x-icon name="lock" width="13" height="13" style="display:inline;vertical-align:-2px" /> perfil privado @endif</p>
                @if($user->bio)<p class="profile-bio">{{ $user->bio }}</p>@endif
                <div class="profile-meta">
                    @if($user->location)<span><x-icon name="pin" /> {{ $user->location }}</span>@endif
                    <span><x-icon name="calendar" /> no Track Score desde {{ $user->created_at->translatedFormat('M \d\e Y') }}</span>
                    @foreach(($user->links ?? []) as $l)<a href="{{ $l['url'] }}" rel="me nofollow noopener ugc" target="_blank"><x-icon name="external" /> {{ $l['label'] }}</a>@endforeach
                    @if($spotifyConnected)<span class="badge-spotify"><i></i> Spotify conectado</span>@endif
                </div>
            </div>
            <div class="profile-actions">
                @if($isMe)
                    <a class="btn btn-ghost" href="{{ route('settings.edit') }}"><x-icon name="edit" /> Editar perfil</a>
                    <span class="act-pair" role="group" aria-label="Spotify e colagens">
                        @if($spotifyConnected)<a class="btn btn-ghost" href="{{ route('spotify.index') }}"><x-icon name="music" /> Spotify</a>@else<a class="btn btn-ghost" href="{{ route('spotify.connect') }}"><x-icon name="music" /> Conectar Spotify</a>@endif
                        <form method="POST" action="{{ route('collages.store') }}">@csrf<button class="btn btn-ghost" type="submit"><x-icon name="disc" /> Criar colagem</button></form>
                    </span>
                @elseif(auth()->check())
                    @if($isFollowing)
                        <form method="POST" action="{{ route('unfollow', $user->username) }}" data-confirm="Você deixará de ver as avaliações de {{ $user->shownName() }} no seu feed." data-confirm-title="Deixar de seguir?" data-confirm-action="Deixar de seguir">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit"><x-icon name="check" /> Seguindo</button></form>
                    @else
                        <form method="POST" action="{{ route('follow', $user->username) }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="plus" /> Seguir</button></form>
                    @endif
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Entrar para seguir</a>
                @endif
                <button class="btn btn-ghost" type="button" data-share="{{ route('profile.show', $user->username) }}" aria-label="Compartilhar perfil"><x-icon name="share" /></button>
            </div>
        </div>
        <div class="profile-stats">
            <div><b>{{ $nf($counts['albums']) }}</b><span>Álbuns avaliados</span></div>
            <div><b>{{ $nf($counts['tracks']) }}</b><span>Músicas avaliadas</span></div>
            <div><b>{{ $nf($counts['favAlbums'] + $counts['favTracks'] + $counts['favArtists']) }}</b><span>Favoritos</span></div>
            <div><b>{{ $nf($counts['lists']) }}</b><span>Listas</span></div>
            @if($can('stats') && $avg)<div><b>{{ number_format($avg, 1, ',', '') }}</b><span>Nota média</span></div>@endif
            @if($can('follows'))
                <a class="profile-stat" href="{{ route('profile.connections', [$user->username, 'seguindo']) }}"><b>{{ $nf($user->following_count) }}</b><span>Seguindo</span></a>
                <a class="profile-stat" href="{{ route('profile.connections', [$user->username, 'seguidores']) }}"><b>{{ $nf($user->followers_count) }}</b><span>Seguidores</span></a>
            @endif
        </div>
    </section>

    <div class="ptabs"><nav class="tabs" aria-label="Seções do perfil">
        @foreach($tabs as $key => $label)<a href="{{ $tabUrl($key) }}" aria-current="{{ $tab === $key ? 'page' : 'false' }}">{{ $label }}</a>@endforeach
    </nav></div>

    <div class="profile-body" style="margin-top:var(--s-5)">
        @if($locked)
            <x-empty icon="lock" title="Este perfil é privado" text="Siga {{ $user->shownName() }} para ver avaliações, favoritos e listas." />
        @elseif($tabHidden)
            <x-empty icon="lock" title="{{ $user->shownName() }} mantém esta seção privada" />
        @else
            @include('profile.tabs.'.$tab)
        @endif
    </div>
</div>

<aside class="profile-aside" aria-label="Resumo">
    @php $np = $nowPlaying ?? null; @endphp
    @if($np && in_array($np['state'], ['playing', 'paused'], true))
        <section class="aside-card now-playing" aria-label="Ouvindo agora">
            <h3><span class="badge-spotify"><i></i> {{ $np['state'] === 'playing' ? 'Ouvindo agora' : 'Pausado' }}</span></h3>
            <div class="media-row" style="padding:0"><x-cover :src="$np['track']['image']" :alt="$np['track']['name']" :size="120" /><div class="grow"><div class="t">@if($np['track']['url'])<a href="{{ $np['track']['url'] }}" target="_blank" rel="noopener">{{ $np['track']['name'] }}</a>@else{{ $np['track']['name'] }}@endif</div><div class="s">{{ $np['track']['artist'] }}</div></div></div>
        </section>
    @elseif($np && $isMe && $np['state'] === 'idle')
        <section class="aside-card now-playing"><h3><span class="badge-spotify"><i></i> Ouvindo agora</span></h3><p class="text-2" style="font-size:.88rem">Nada tocando no momento. Dê play no Spotify e atualize a página.</p></section>
    @elseif($np && $isMe && $np['state'] === 'needs_scope')
        <section class="aside-card"><h3>Ouvindo agora</h3><p class="text-2" style="font-size:.88rem;margin-bottom:var(--s-3)">Para mostrar o que você está ouvindo, reconecte o Spotify e aceite a nova permissão.</p><a class="btn btn-ghost btn-sm" href="{{ route('spotify.connect') }}">Reconectar Spotify</a></section>
    @elseif($isMe && ! $spotifyConnected)
        <section class="aside-card"><h3>Spotify</h3><p class="text-2" style="font-size:.88rem;margin-bottom:var(--s-3)">Conecte sua conta para mostrar artistas e músicas mais ouvidos. É opcional.</p><a class="btn btn-ghost btn-sm" href="{{ route('settings.edit') }}#spotify">Conectar Spotify</a></section>
    @endif

    @if($asideFavorites->isNotEmpty())
        <details class="aside-card fold" data-open-mobile><summary><h3>Favoritos</h3><a href="{{ $tabUrl('favoritos') }}">Ver todos</a></summary>
            @foreach($asideFavorites as $a)<a class="media-row" style="padding:6px 0" href="{{ route('albums.show', $a->slug) }}"><x-cover :src="$a->cover_url" :alt="$a->title" :size="120" /><div class="grow"><div class="t">{{ $a->title }}</div><div class="s">{{ $a->artistNames() }}</div></div></a>@endforeach
        </details>
    @endif

    @if($asideGenres->isNotEmpty())
        <section class="aside-card"><h3>Gêneros mais avaliados</h3><div class="chips">@foreach($asideGenres as $g)<span class="tag">{{ $g }}</span>@endforeach</div><p class="sp-note">Calculado a partir dos álbuns que {{ $isMe ? 'você avaliou' : $user->shownName().' avaliou' }}.</p></section>
    @endif

    @if($isMe)
        <section class="aside-cta"><x-logo :white="true" :word="false" :size="28" /><p>Continue explorando o universo da música com o Track Score.</p><a class="btn" href="{{ route('discover') }}">Explorar agora</a></section>
    @endif
</aside>
</div>
@endsection
