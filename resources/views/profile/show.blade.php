@extends('layouts.app')
@section('title', $user->shownName().' (@'.$user->username.')')
@section('content')
<div class="container">
    <header class="profile-head">
        <x-avatar :user="$user" class="lg" />
        <div style="flex:1;min-width:0">
            <h1>{{ $user->shownName() }}</h1>
            <p class="handle">{{ '@'.$user->username }} · no TrackScore desde {{ $user->created_at->translatedFormat('F \d\e Y') }}@if($user->is_private) · <x-icon name="lock" width="14" height="14" style="display:inline;vertical-align:-2px" /> perfil privado @endif</p>
            @if($user->bio)<p class="text-2" style="margin-top:8px;max-width:60ch;white-space:pre-line">{{ $user->bio }}</p>@endif
            <div class="profile-counts">
                <div><b>{{ $albumCount }}</b>álbuns avaliados</div>
                <div><b>{{ $trackCount }}</b>músicas avaliadas</div>
                @if($can('follows') || $isMe)
                    <a href="{{ route('profile.connections', [$user->username, 'seguidores']) }}"><b>{{ $user->followers_count }}</b>seguidores</a>
                    <a href="{{ route('profile.connections', [$user->username, 'seguindo']) }}"><b>{{ $user->following_count }}</b>seguindo</a>
                @endif
                @if($avg && $can('stats'))<div><b>{{ number_format($avg, 1, ',', '') }}</b>nota média</div>@endif
            </div>
        </div>
        <div class="row">
            @if($isMe)
                <a class="btn btn-ghost" href="{{ route('settings.edit') }}"><x-icon name="settings" /> Editar perfil</a>
                <a class="btn btn-ghost" href="{{ route('stats.index') }}"><x-icon name="chart" /> Estatísticas</a>
            @elseif(auth()->check())
                @if($isFollowing)
                    <form method="POST" action="{{ route('unfollow', $user->username) }}">@csrf @method('DELETE')<button class="btn btn-ghost" type="submit"><x-icon name="check" /> Seguindo</button></form>
                @else
                    <form method="POST" action="{{ route('follow', $user->username) }}">@csrf<button class="btn btn-primary" type="submit"><x-icon name="plus" /> Seguir</button></form>
                @endif
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Entrar para seguir</a>
            @endif
            <button class="btn btn-ghost" type="button" data-share="{{ route('profile.show', $user->username) }}"><x-icon name="share" /></button>
        </div>
    </header>

    @if($locked)
        <x-empty icon="lock" title="Este perfil é privado" text="Siga {{ $user->shownName() }} para ver avaliações, favoritos e listas." />
    @else
        @if($highlights->isNotEmpty())
            <x-section title="Destaques" sub="Os álbuns que definem o gosto de {{ $user->shownName() }}." style="margin-top:var(--s-4)">
                <div class="highlights">@foreach($highlights as $a)<x-album-card :album="$a" />@endforeach</div>
            </x-section>
        @endif

        @if($nowListening->isNotEmpty())
            <x-section title="Ouvindo agora"><div class="rail">@foreach($nowListening as $e)<x-album-card :album="$e->album" />@endforeach</div></x-section>
        @endif

        @if($can('reviews'))
            <x-section title="Avaliações recentes">
                @forelse($recent as $review)
                    <div class="review-card" style="margin-bottom:12px"><a href="{{ route('albums.show', $review->album->slug) }}"><x-cover :src="$review->album->cover_url" :alt="$review->album->title" :size="250" /></a>
                        <div style="min-width:0"><div class="row-between"><div><a href="{{ route('albums.show', $review->album->slug) }}"><strong>{{ $review->album->title }}</strong></a><div class="muted" style="font-size:.88rem">{{ $review->album->artists->pluck('name')->join(', ') }}</div></div><div class="score"><x-stars :value="$review->rating" :size="14" />{{ number_format($review->rating, 1, ',', '') }}</div></div>
                        @if($review->body && ! $review->contains_spoilers)<p class="text-2 clamp-3" style="margin-top:6px">{{ $review->body }}</p>@elseif($review->body)<p class="muted" style="margin-top:6px;font-size:.88rem">Contém spoilers — abra o álbum para ler.</p>@endif</div></div>
                @empty
                    <x-empty icon="star" title="Nenhuma avaliação ainda" />
                @endforelse
            </x-section>
            @if($trackRecent->isNotEmpty())
                <x-section title="Músicas avaliadas"><div class="panel-flat" style="padding:var(--s-2)">@foreach($trackRecent as $r)
                    <a class="media-row" href="{{ route('tracks.show', $r->track->slug) }}"><x-cover :src="$r->track->cover_url" :alt="$r->track->title" :size="120" /><div class="grow"><div class="t">{{ $r->track->title }}</div><div class="s">{{ $r->track->artistNames() }}</div></div><div class="score"><x-stars :value="$r->rating" :size="13" /></div></a>@endforeach</div></x-section>
            @endif
        @else
            <x-section title="Avaliações"><x-empty icon="lock" title="Avaliações privadas" /></x-section>
        @endif

        @if($favoriteAlbums->isNotEmpty())
            <x-section title="Álbuns favoritos"><div class="rail">@foreach($favoriteAlbums as $a)<x-album-card :album="$a" />@endforeach</div></x-section>
        @endif
        @if($favoriteArtists->isNotEmpty())
            <x-section title="Artistas favoritos"><div class="rail">@foreach($favoriteArtists as $a)<a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" /><div class="card-title">{{ $a->name }}</div></a>@endforeach</div></x-section>
        @endif
        @if($favoriteTracks->isNotEmpty())
            <x-section title="Músicas favoritas"><div class="panel-flat" style="padding:var(--s-2)">@foreach($favoriteTracks as $t)
                <a class="media-row" href="{{ route('tracks.show', $t->slug) }}"><x-cover :src="$t->cover_url" :alt="$t->title" :size="120" /><div class="grow"><div class="t">{{ $t->title }}</div><div class="s">{{ $t->artistNames() }}</div></div></a>@endforeach</div></x-section>
        @endif

        @if($lists->isNotEmpty())
            <x-section title="Listas" :href="$isMe ? route('lists.index') : null"><div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $l)<x-list-card :list="$l" />@endforeach</div></x-section>
        @endif

        @if($activity->isNotEmpty())
            <x-section title="Atividade recente"><div class="panel-flat" style="padding:4px var(--s-5)">@foreach($activity as $a)@include('partials.feed-item', ['activity' => $a])@endforeach</div></x-section>
        @endif
    @endif
</div>
@endsection
