@extends('layouts.app')
@section('title', 'Spotify')
@section('content')
<div class="container page">
    <div class="page-head"><div><p class="eyebrow">Spotify</p><h1>Sua música no Spotify</h1><p class="lead">Reprodução real da conta conectada, separada das suas avaliações.</p></div></div>

    @php $np = $nowPlaying; @endphp
    @if($np && in_array($np['state'], ['playing', 'paused'], true))
        <section class="aside-card now-playing" style="margin-bottom:var(--s-5);max-width:520px" aria-label="Ouvindo agora">
            <h3><span class="badge-spotify"><i></i> {{ $np['state'] === 'playing' ? 'Ouvindo agora' : 'Pausado' }}</span></h3>
            <div class="media-row" style="padding:0"><x-cover :src="$np['track']['image']" :alt="$np['track']['name']" :size="120" /><div class="grow"><div class="t">@if($np['track']['url'])<a href="{{ $np['track']['url'] }}" target="_blank" rel="noopener">{{ $np['track']['name'] }}</a>@else{{ $np['track']['name'] }}@endif</div><div class="s">{{ $np['track']['artist'] }}</div></div></div>
        </section>
    @elseif($np && $np['state'] === 'idle')
        <p class="muted" style="margin-bottom:var(--s-5)"><span class="badge-spotify"><i></i> Ouvindo agora</span> &nbsp;Nada tocando no momento. Dê play no Spotify e atualize a página.</p>
    @elseif($np && $np['state'] === 'needs_scope')
        <div class="alert info" style="margin-bottom:var(--s-5)"><x-icon name="info" /><span>Para mostrar o que você está ouvindo agora, <a class="link" href="{{ route('spotify.connect') }}">reconecte o Spotify</a> e aceite a nova permissão.</span></div>
    @endif

    @include('partials.spotify-panel')
</div>
@endsection
