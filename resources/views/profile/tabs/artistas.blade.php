@if($reviewedArtists->isEmpty() && $favoriteArtists->isEmpty())
    <x-empty icon="users" title="Nenhum artista ainda" text="Os artistas aparecem aqui conforme os álbuns são avaliados ou favoritados." />
@endif
@if($reviewedArtists->isNotEmpty())
    <x-section title="Mais avaliados" sub="Pelo número de álbuns avaliados." style="margin-top:0">
        <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr))">
            @foreach($reviewedArtists as $a)
                <a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" />
                    <div class="card-title">{{ $a->name }}</div><div class="card-sub">{{ $a->reviews_count }} {{ $a->reviews_count == 1 ? 'álbum' : 'álbuns' }} · média {{ number_format($a->reviews_avg, 1, ',', '') }}</div></a>
            @endforeach
        </div>
    </x-section>
@endif
@if($favoriteArtists->isNotEmpty())
    <x-section title="Artistas favoritos" :style="$reviewedArtists->isEmpty() ? 'margin-top:0' : ''">
        <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(140px,1fr))">@foreach($favoriteArtists as $a)<a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" /><div class="card-title">{{ $a->name }}</div></a>@endforeach</div>
    </x-section>
@endif
