@if($favoriteAlbums->isEmpty() && $favoriteTracks->isEmpty() && $favoriteArtists->isEmpty())
    <x-empty icon="heart" title="Nenhum favorito ainda" text="{{ $isMe ? 'Use o botão Favoritar nas páginas de álbuns, músicas e artistas. Não há limite.' : '' }}" />
@endif
@if($favoriteAlbums->isNotEmpty())
    <x-section title="Álbuns ({{ $favoriteAlbums->count() }})" :sub="count($highlights) ? 'Os marcados como destaque aparecem no topo do perfil.' : null" style="margin-top:0">
        <div class="shelf">@foreach($favoriteAlbums as $a)
            <a class="shelf-item" href="{{ route('albums.show', $a->slug) }}"><x-cover :src="$a->cover_url" :alt="$a->title" :size="300" />@if(in_array($a->id, $highlights))<span class="ribbon">Destaque</span>@endif<div class="si-title">{{ $a->title }}</div><div class="si-sub">{{ $a->artistNames() }}</div></a>
        @endforeach</div>
    </x-section>
@endif
@if($favoriteTracks->isNotEmpty())
    <x-section title="Músicas ({{ $favoriteTracks->count() }})"><div class="panel-flat" style="padding:var(--s-2)">@foreach($favoriteTracks as $t)
        <a class="media-row" href="{{ route('tracks.show', $t->slug) }}"><x-cover :src="$t->cover_url" :alt="$t->title" :size="120" /><div class="grow"><div class="t">{{ $t->title }}</div><div class="s">{{ $t->artistNames() }}@if($t->album) · {{ $t->album->title }}@endif</div></div><div class="end">{{ $t->durationLabel() }}</div></a>@endforeach</div></x-section>
@endif
@if($favoriteArtists->isNotEmpty())
    <x-section title="Artistas ({{ $favoriteArtists->count() }})"><div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr))">@foreach($favoriteArtists as $a)<a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" /><div class="card-title">{{ $a->name }}</div></a>@endforeach</div></x-section>
@endif
