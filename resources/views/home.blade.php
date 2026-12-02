@extends('layouts.app')
@section('content')
<div class="container page">
@guest
    <section class="hero">
        <div class="hero-art" aria-hidden="true">
            @foreach(array_slice($trending, 0, 9) as $a)<x-cover :src="$a['cover']" :size="250" alt="" />@endforeach
        </div>
        <p class="eyebrow">TrackScore</p>
        <h1>Your music, <em>your history</em>, your perspective.</h1>
        <p>Avalie álbuns e músicas, monte listas, descubra artistas e acompanhe o que a comunidade está ouvindo — tudo em um catálogo compartilhado.</p>
        <div class="actions">
            <a class="btn btn-light" href="{{ route('register') }}">Criar conta grátis</a>
            <a class="btn btn-ghost" href="{{ route('discover') }}">Explorar o catálogo</a>
        </div>
        <div class="stat-row">
            <div><strong>{{ number_format($stats['albums'], 0, ',', '.') }}</strong><span>álbuns no catálogo</span></div>
            <div><strong>{{ number_format($stats['reviews'], 0, ',', '.') }}</strong><span>avaliações</span></div>
            <div><strong>{{ number_format($stats['users'], 0, ',', '.') }}</strong><span>pessoas</span></div>
        </div>
    </section>
@else
    <div class="page-head" style="margin-bottom:var(--s-5)">
        <div>
            <p class="eyebrow">Início</p>
            <h1>Olá, {{ auth()->user()->shownName() }}</h1>
            <p class="lead">O que você está ouvindo hoje?</p>
        </div>
        <a class="btn btn-primary" href="{{ route('search') }}"><x-icon name="search" /> Buscar para avaliar</a>
    </div>

    <div class="layout-side">
        <div>
            @if($listening->isNotEmpty() || $want->isNotEmpty())
                <section>
                    <div class="section-head"><h2>Sua biblioteca</h2><a class="link" href="{{ route('library.index') }}">Abrir</a></div>
                    @if($listening->isNotEmpty())
                        <p class="label" style="margin-bottom:10px">Ouvindo agora</p>
                        <div class="rail">@foreach($listening as $e)<x-album-card :album="$e->album" />@endforeach</div>
                    @endif
                    @if($want->isNotEmpty())
                        <p class="label" style="margin:14px 0 10px">Quero ouvir</p>
                        <div class="rail">@foreach($want as $e)<x-album-card :album="$e->album" />@endforeach</div>
                    @endif
                </section>
            @endif

            <section class="section" style="margin-top:{{ ($listening->isNotEmpty() || $want->isNotEmpty()) ? 'var(--s-7)' : '0' }}">
                <div class="section-head"><div><h2>Atividade de quem você segue</h2><p class="sub">Avaliações, listas e favoritos recentes.</p></div></div>
                @if($feed->isEmpty())
                    <x-empty icon="users" title="Seu feed ainda está vazio" text="Siga pessoas para ver o que elas estão avaliando e favoritando. Suas próprias atividades também aparecem aqui.">
                        <a class="btn btn-ghost" href="{{ route('community') }}">Encontrar pessoas</a>
                    </x-empty>
                @else
                    <div class="panel-flat" style="padding:4px var(--s-5)">
                        @foreach($feed as $activity)@include('partials.feed-item', ['activity' => $activity])@endforeach
                    </div>
                    {{ $feed->links() }}
                @endif
            </section>
        </div>

        <aside class="stack" style="gap:var(--s-5)">
            @if($suggestedUsers->isNotEmpty())
                <div class="panel">
                    <h3>Pessoas para seguir</h3>
                    <div class="stack" style="gap:var(--s-3)">
                        @foreach($suggestedUsers as $u)
                            <div class="row-between">
                                <a class="row" href="{{ route('profile.show', $u->username) }}"><x-avatar :user="$u" /><span><strong>{{ $u->shownName() }}</strong><br><small class="muted">{{ $u->reviews_count }} avaliações</small></span></a>
                                <form method="POST" action="{{ route('follow', $u->username) }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Seguir</button></form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="panel-brand">
                <h3 style="margin-bottom:6px">Seu diário musical</h3>
                <p class="text-2" style="font-size:.9rem;margin-bottom:14px">Notas, médias, artistas e gêneros mais presentes nas suas avaliações.</p>
                <a class="btn btn-light btn-sm" href="{{ route('stats.index') }}">Ver estatísticas</a>
            </div>
        </aside>
    </div>
@endguest

    <x-section title="Em alta agora" sub="Álbuns mais tocados globalmente segundo o Deezer." :href="route('discover')" more="Descobrir mais">
        @if(count($trending))
            <div class="rail">@foreach($trending as $item)<x-item-card :item="$item" />@endforeach</div>
        @else
            <x-empty icon="alert" title="Fontes musicais indisponíveis" text="Não conseguimos carregar as paradas agora. O catálogo da comunidade continua disponível." />
        @endif
    </x-section>

    @if(count($recent))
        <x-section title="Lançamentos recentes" sub="Entre os mais ouvidos, lançados nos últimos meses.">
            <div class="rail">@foreach($recent as $item)<x-item-card :item="$item" />@endforeach</div>
        </x-section>
    @endif

    <x-section title="Avaliações da comunidade" :href="route('community')">
        @forelse($reviews as $review)
            <div class="review-card" style="margin-bottom:12px">
                <a href="{{ route('albums.show', $review->album->slug) }}"><x-cover :src="$review->album->cover_url" :alt="$review->album->title" :size="250" /></a>
                <div style="min-width:0">
                    <div class="review-head"><a href="{{ route('profile.show', $review->user->username) }}"><strong>{{ $review->user->shownName() }}</strong></a><x-stars :value="$review->rating" :size="14" /></div>
                    <div class="muted" style="font-size:.85rem"><a class="link" href="{{ route('albums.show', $review->album->slug) }}">{{ $review->album->title }}</a> · {{ $review->album->artists->pluck('name')->join(', ') }}</div>
                    @if($review->body)<p class="text-2 clamp-3" style="margin-top:6px">{{ $review->body }}</p>@endif
                </div>
            </div>
        @empty
            <x-empty icon="star" title="Ainda não há avaliações" text="Seja a primeira pessoa a avaliar um álbum.">
                <a class="btn btn-primary" href="{{ route('search') }}">Buscar um álbum</a>
            </x-empty>
        @endforelse
    </x-section>

    @if($lists->isNotEmpty())
        <x-section title="Listas em destaque" :href="route('lists.index')">
            <div class="grid-covers" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">@foreach($lists as $list)<x-list-card :list="$list" />@endforeach</div>
        </x-section>
    @endif
</div>
@endsection
