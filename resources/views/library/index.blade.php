@extends('layouts.app')
@section('title', 'Biblioteca')
@section('content')
@php $statuses = \App\Models\LibraryEntry::STATUSES; $total = $counts->sum(); @endphp
<div class="container page">
    <div class="page-head">
        <div><p class="eyebrow">Biblioteca</p><h1>Sua biblioteca</h1><p class="lead">Tudo o que você ouviu, está ouvindo ou quer ouvir. Seus favoritos ficam na aba ao lado.</p></div>
        <a class="btn btn-primary" href="{{ route('search') }}"><x-icon name="plus" /> Adicionar álbum</a>
    </div>

    <nav class="tabs" aria-label="Seções da biblioteca">
        <a href="{{ route('library.index') }}" aria-current="{{ ! $view && ! $statusOk ? 'page' : 'false' }}">Tudo <span class="count">{{ $total }}</span></a>
        @foreach($statuses as $k => $label)<a href="{{ route('library.index', ['status' => $k]) }}" aria-current="{{ $statusOk === $k ? 'page' : 'false' }}">{{ $label }} <span class="count">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
        <a href="{{ route('library.index', ['aba' => 'favoritos']) }}" aria-current="{{ $view === 'favoritos' ? 'page' : 'false' }}">Favoritos</a>
        <a href="{{ route('reviews.index') }}">Avaliações</a>
    </nav>

    @if($view === 'favoritos')
        <x-section title="Álbuns favoritos" style="margin-top:0">
            @if($favAlbums->isEmpty())<x-empty icon="heart" title="Nenhum álbum favorito" text="Use o botão Favoritar na página de um álbum." />
            @else<div class="grid-covers">@foreach($favAlbums as $a)<x-album-card :album="$a" />@endforeach</div>@endif
        </x-section>
        <x-section title="Músicas favoritas">
            @if($favTracks->isEmpty())<x-empty icon="heart" title="Nenhuma música favorita" />
            @else<div class="panel-flat" style="padding:var(--s-2)">@foreach($favTracks as $t)
                <a class="media-row" href="{{ route('tracks.show', $t->slug) }}"><x-cover :src="$t->cover_url" :alt="$t->title" :size="120" /><div class="grow"><div class="t">{{ $t->title }}</div><div class="s">{{ $t->artistNames() }}@if($t->album) · {{ $t->album->title }}@endif</div></div><div class="end">{{ $t->durationLabel() }}</div></a>
            @endforeach</div>@endif
        </x-section>
        <x-section title="Artistas favoritos">
            @if($favArtists->isEmpty())<x-empty icon="heart" title="Nenhum artista favorito" />
            @else<div class="rail">@foreach($favArtists as $a)<a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" /><div class="card-title">{{ $a->name }}</div></a>@endforeach</div>@endif
        </x-section>
    @else
        @if($entries->isEmpty())
            <x-empty icon="library" title="{{ $statusOk ? 'Nada em “'.$statuses[$statusOk].'”' : 'Sua biblioteca está vazia' }}" text="Abra um álbum e use o botão Biblioteca para marcar como ouvido, ouvindo agora ou quero ouvir. Ao avaliar, o álbum entra aqui como ouvido.">
                <a class="btn btn-primary" href="{{ route('search') }}">Buscar álbuns</a></x-empty>
        @else
            <div class="grid-covers">
                @foreach($entries as $entry)
                    <div>
                        <x-album-card :album="$entry->album" :rating="$ratings[$entry->album_id] ?? null" />
                        <div class="card-meta" style="margin-top:4px"><span class="tag">{{ $statuses[$entry->status] }}</span></div>
                    </div>
                @endforeach
            </div>
            {{ $entries->links() }}
        @endif
    @endif
</div>
@endsection
