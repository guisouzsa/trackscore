@extends('layouts.app')
@section('title', $collage->title)
@push('head') @vite(['resources/js/collage.js']) <script>window.__collage = @json($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);</script> @endpush
@section('content')
<div class="container page col-page" style="max-width:860px">
    <div class="page-head"><div><p class="eyebrow">Colagem</p><h1>{{ $collage->title }}</h1><p class="lead">por <a class="link" href="{{ route('profile.show', $collage->user->username) }}">{{ '@'.$collage->user->username }}</a>@unless($collage->is_public) · só você vê este link @endunless</p></div>
        @if($isOwner)<a class="btn btn-ghost" href="{{ route('collages.edit', $collage) }}">Editar</a>@endif</div>
    <div class="col-canvas-wrap"><canvas class="col-canvas" data-canvas width="1080" height="1080" aria-label="Colagem {{ $collage->title }}"></canvas></div>
    <div class="col-export" style="margin-top:var(--s-4)"><button type="button" class="btn btn-primary" data-act="download">Baixar PNG</button><button type="button" class="btn btn-light" data-act="share">Compartilhar</button><button type="button" class="btn btn-ghost" data-act="copy">Copiar link</button></div>
</div>
@endsection
