@php $tabUrl = fn ($t) => route('profile.tab', [$user->username, $t]); @endphp
@if($highlights->isNotEmpty())
    <x-section title="Destaques" sub="Os álbuns que definem o gosto de {{ $user->shownName() }}." style="margin-top:0">
        <div class="highlights">@foreach($highlights as $a)<x-album-card :album="$a" />@endforeach</div>
    </x-section>
@endif

@if($nowListening->isNotEmpty())
    <x-section title="Ouvindo agora" :style="$highlights->isNotEmpty() ? '' : 'margin-top:0'"><div class="rail">@foreach($nowListening as $e)<x-album-card :album="$e->album" />@endforeach</div></x-section>
@endif

@if($can('reviews'))
    <x-section title="Avaliações recentes" :href="$tabUrl('avaliacoes')" :style="($highlights->isNotEmpty() || $nowListening->isNotEmpty()) ? '' : 'margin-top:0'">
        @if($recent->isEmpty())<x-empty icon="star" title="Nenhuma avaliação ainda" />
        @else @include('partials.review-cards', ['reviews' => $recent, 'favIds' => []]) @endif
    </x-section>
    @if($topArtists->isNotEmpty())
        <x-section title="Artistas mais avaliados" :href="$tabUrl('artistas')">
            <div class="rail">@foreach($topArtists as $a)<a href="{{ route('artists.show', $a->slug) }}" class="card round"><x-cover :src="$a->image_url" :alt="$a->name" :size="300" :round="true" /><div class="card-title">{{ $a->name }}</div><div class="card-sub">{{ $a->reviews_count }} {{ $a->reviews_count == 1 ? 'álbum' : 'álbuns' }}</div></a>@endforeach</div>
        </x-section>
    @endif
    @if($trackRecent->isNotEmpty())
        <x-section title="Músicas avaliadas" :href="$tabUrl('musicas')"><div class="panel-flat" style="padding:var(--s-2)">@foreach($trackRecent as $r)
            <a class="media-row" href="{{ route('tracks.show', $r->track->slug) }}"><x-cover :src="$r->track->cover_url" :alt="$r->track->title" :size="120" /><div class="grow"><div class="t">{{ $r->track->title }}</div><div class="s">{{ $r->track->artistNames() }}</div></div><div class="score"><x-stars :value="$r->rating" :size="13" /></div></a>@endforeach</div></x-section>
    @endif
@else
    <x-empty icon="lock" title="Avaliações privadas" />
@endif

@if($favoriteAlbums->isNotEmpty())
    <x-section title="Álbuns favoritos" :href="$tabUrl('favoritos')"><div class="rail">@foreach($favoriteAlbums as $a)<x-album-card :album="$a" />@endforeach</div></x-section>
@endif
@if($favoriteTracks->isNotEmpty())
    <x-section title="Músicas favoritas" :href="$tabUrl('favoritos')"><div class="panel-flat" style="padding:var(--s-2)">@foreach($favoriteTracks as $t)
        <a class="media-row" href="{{ route('tracks.show', $t->slug) }}"><x-cover :src="$t->cover_url" :alt="$t->title" :size="120" /><div class="grow"><div class="t">{{ $t->title }}</div><div class="s">{{ $t->artistNames() }}</div></div></a>@endforeach</div></x-section>
@endif

@if($distribution && array_sum($distribution) > 0)
    @php $max = max($distribution) ?: 1; @endphp
    <x-section title="Resumo das notas" :href="$tabUrl('estatisticas')"><div class="panel"><div class="bars">@foreach($distribution as $k => $n)<div class="bar" title="{{ $n }} com nota {{ str_replace('.', ',', $k) }}"><i style="height:{{ max(3, $n / $max * 100) }}%"></i><span>{{ str_replace('.0', '', str_replace('.', ',', $k)) }}</span></div>@endforeach</div></div></x-section>
@endif

@if($lists->isNotEmpty())
    <x-section title="Listas em destaque" :href="$tabUrl('listas')"><div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $l)<x-list-card :list="$l" />@endforeach</div></x-section>
@endif

@if($activity->isNotEmpty())
    <x-section title="Atividade recente"><div class="panel-flat" style="padding:4px var(--s-5)">@foreach($activity as $a)@include('partials.feed-item', ['activity' => $a])@endforeach</div></x-section>
@endif
