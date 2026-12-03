@extends('layouts.app')
@section('title', $album->title.' — '.$album->artistNames())
@section('description', $album->title.' de '.$album->artistNames().' no TrackScore: avaliações, faixas e listas.')
@php
    $statuses = \App\Models\LibraryEntry::STATUSES;
    $discs = $album->tracks->groupBy('disc_number');
@endphp
@section('content')
<div class="container">
    <header class="detail-head">
        <x-cover :src="$album->cover_url" :alt="'Capa de '.$album->title" :size="600" :eager="true" />
        <div>
            <p class="eyebrow">{{ $album->typeLabel() }}@if($album->edition) · {{ str_replace('|', ' / ', $album->edition) }}@endif</p>
            <h1>{{ $album->title }}</h1>
            <p class="by">
                @foreach($album->artists as $artist)<a class="link" href="{{ route('artists.show', $artist->slug) }}">{{ $artist->name }}</a>@if(! $loop->last), @endif @endforeach
            </p>
            <div class="meta-line">
                @if($album->release_year)<span>{{ $album->release_date ? $album->release_date->translatedFormat('d \d\e F \d\e Y') : $album->release_year }}</span>@endif
                @if($album->track_count)<span>{{ $album->track_count }} faixas</span>@endif
                @if($album->durationLabel())<span>{{ $album->durationLabel() }}</span>@endif
                @if($album->label)<span>{{ $album->label }}</span>@endif
            </div>
            @if($album->genres->isNotEmpty())<div class="chips" style="margin-top:var(--s-3)">@foreach($album->genres as $g)<span class="tag">{{ $g->name }}</span>@endforeach</div>@endif

            <div class="row" style="margin-top:var(--s-4);gap:var(--s-5)">
                @if($average)
                    <div class="score"><span class="score-big">{{ number_format($average, 1, ',', '') }}</span><span><x-stars :value="$average" :size="18" /><br><small>{{ $count }} avaliações da comunidade</small></span></div>
                @elseif($count)
                    <div class="score"><span><x-stars :value="$rawAverage" :size="18" /><br><small>{{ $count }} avaliação{{ $count > 1 ? 'ões' : '' }} — poucas para uma média</small></span></div>
                @else
                    <span class="muted">Ainda sem avaliações. Seja o primeiro.</span>
                @endif
            </div>

            <div class="actions-row">
                @auth
                    <a class="btn btn-primary" href="#avaliar"><x-icon name="star" /> {{ $myReview ? 'Editar minha avaliação' : 'Avaliar' }}</a>
                    <form method="POST" action="{{ route('favorites.album', $album) }}" class="inline-form">@csrf
                        <button class="btn btn-ghost {{ $isFavorite ? 'is-active' : '' }}" type="submit" aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"><x-icon name="heart" fill="{{ $isFavorite ? 'currentColor' : 'none' }}" /> {{ $isFavorite ? 'Favorito' : 'Favoritar' }}</button>
                    </form>
                    @if($isFavorite)
                        <form method="POST" action="{{ route('favorites.highlight', $album) }}" class="inline-form">@csrf
                            <button class="btn btn-ghost {{ $highlight ? 'is-active' : '' }}" type="submit" title="Os 4 destaques aparecem no topo do seu perfil"><x-icon name="sparkle" /> {{ $highlight ? 'Destaque #'.$highlight : 'Destacar no perfil' }}</button>
                        </form>
                    @endif
                    <div class="menu" data-menu>
                        <button class="btn btn-ghost" type="button" data-menu-btn aria-expanded="false" aria-haspopup="true"><x-icon name="library" /> {{ $entry ? $statuses[$entry->status] : 'Biblioteca' }} <x-icon name="chevron-down" width="16" height="16" /></button>
                        <div class="menu-panel" data-menu-panel hidden>
                            @foreach($statuses as $key => $label)
                                <form method="POST" action="{{ route('library.set', $album) }}">@csrf<input type="hidden" name="status" value="{{ $key }}"><button type="submit">@if($entry && $entry->status === $key)<x-icon name="check" />@else<span style="width:18px"></span>@endif {{ $label }}</button></form>
                            @endforeach
                            @if($entry)<hr><form method="POST" action="{{ route('library.remove', $album) }}" data-confirm="O álbum sai da sua biblioteca. Sua avaliação e seus favoritos não são apagados." data-confirm-title="Remover da biblioteca?" data-confirm-action="Remover">@csrf @method('DELETE')<button type="submit"><x-icon name="x" /> Remover da biblioteca</button></form>@endif
                        </div>
                    </div>
                    @if($userLists->isNotEmpty())
                        <div class="menu" data-menu>
                            <button class="btn btn-ghost" type="button" data-menu-btn aria-expanded="false" aria-haspopup="true"><x-icon name="list" /> Adicionar à lista</button>
                            <div class="menu-panel" data-menu-panel hidden>
                                @foreach($userLists as $l)
                                    <form method="POST" action="{{ route('lists.items.add', $l) }}">@csrf<input type="hidden" name="type" value="album"><input type="hidden" name="slug" value="{{ $album->slug }}"><button type="submit">{{ $l->title }}</button></form>
                                @endforeach
                                <hr><a href="{{ route('lists.create') }}"><x-icon name="plus" /> Nova lista</a>
                            </div>
                        </div>
                    @else
                        <a class="btn btn-ghost" href="{{ route('lists.create') }}"><x-icon name="list" /> Criar lista</a>
                    @endif
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}"><x-icon name="star" /> Entrar para avaliar</a>
                @endauth
                <button class="btn btn-ghost" type="button" data-share="{{ route('albums.show', $album->slug) }}"><x-icon name="share" /> Compartilhar</button>
            </div>
        </div>
    </header>

    <div class="layout-side">
        <div>
            <section id="faixas">
                <div class="section-head"><h2>Faixas</h2><span class="muted" style="font-size:.88rem">{{ $album->tracks->count() }} {{ $album->tracks->count() === 1 ? 'faixa' : 'faixas' }}</span></div>
                @if($album->tracks->isEmpty())
                    <x-empty icon="music" title="Tracklist indisponível" text="A fonte não forneceu a lista de faixas deste lançamento." />
                @else
                    <div class="panel-flat" style="padding:var(--s-2)">
                        @foreach($discs as $disc => $tracks)
                            @if($discs->count() > 1)<p class="disc-title">Disco {{ $disc }}</p>@endif
                            <ol class="tracklist">
                                @foreach($tracks as $t)
                                    @php $ts = $trackStats[$t->id] ?? null; $mine = $myTrackRatings[$t->id] ?? null; @endphp
                                    <li>
                                        <span class="n">{{ $t->track_number }}</span>
                                        <a href="{{ route('tracks.show', $t->slug) }}" class="tt">{{ $t->title }}@if($t->explicit) <span class="tag" style="margin-left:6px">E</span>@endif
                                            @if($t->artists->pluck('name')->join(', ') !== $album->artistNames())<small>{{ $t->artists->pluck('name')->join(', ') }}</small>@endif</a>
                                        <span class="track-extra">
                                            @if($mine)<span class="score" title="Sua nota"><x-stars :value="$mine" :size="12" /></span>
                                            @elseif($ts && $ts->c >= 2)<span class="muted" style="font-size:.8rem" title="Média da comunidade">★ {{ number_format($ts->a, 1, ',', '') }}</span>@endif
                                        </span>
                                        <span class="dur">{{ $t->durationLabel() }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="section" id="avaliar">
                <div class="section-head"><h2>{{ $myReview ? 'Sua avaliação' : 'Avaliar este lançamento' }}</h2></div>
                @auth
                    <form method="POST" action="{{ route('reviews.store', $album) }}" class="panel" data-guard="Avaliação do álbum" data-draft>
                        @csrf
                        <div class="field"><span class="label">Sua nota</span>
                            <x-rating-input :value="old('rating', $myReview?->rating)" />
                            @error('rating')<span class="error-text" role="alert">{{ $message }}</span>@enderror
                        </div>
                        <div class="field"><label for="comentario">Sua opinião <span class="muted">(opcional)</span></label>
                            <textarea class="textarea @error('comentario') is-invalid @enderror" id="comentario" name="comentario" maxlength="5000" placeholder="O que esse disco significa para você?">{{ old('comentario', $myReview?->body) }}</textarea>
                            @error('comentario')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <label class="check" style="margin-bottom:var(--s-4)"><input type="checkbox" name="contains_spoilers" value="1" @checked(old('contains_spoilers', $myReview?->contains_spoilers))> Minha opinião contém spoilers</label>
                        <div class="row">
                            <button class="btn btn-primary" type="submit">{{ $myReview ? 'Salvar alterações' : 'Publicar avaliação' }}</button>
                            @if($myReview)<span class="muted" style="font-size:.85rem">Avaliado em {{ $myReview->created_at->format('d/m/Y') }}</span>@endif
                        </div>
                    </form>
                    @if($myReview)
                        <a class="btn btn-ghost btn-sm" style="margin-top:var(--s-3)" href="{{ route('cards.album', $myReview) }}"><x-icon name="share" /> Criar card</a>
                        <form method="POST" action="{{ route('reviews.destroy', $myReview) }}" style="margin-top:var(--s-3)" data-confirm="Sua nota e sua opinião sobre este lançamento serão removidas permanentemente. Isso não pode ser desfeito." data-confirm-title="Excluir avaliação?">@csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash" /> Excluir minha avaliação</button></form>
                    @endif
                @else
                    <x-empty icon="user" title="Entre para avaliar" text="Crie uma conta gratuita para dar nota, escrever sua opinião e montar sua biblioteca."><a class="btn btn-primary" href="{{ route('register') }}">Criar conta</a></x-empty>
                @endauth
            </section>

            <section class="section" id="avaliacoes">
                <div class="section-head"><h2>Avaliações da comunidade</h2></div>
                @forelse($reviews as $review)
                    @php $review->setRelation('album', $album); @endphp
                    @include('partials.review', ['review' => $review, 'withComments' => true])
                @empty
                    <x-empty icon="star" title="Nenhuma avaliação ainda" text="Quando alguém avaliar este lançamento, as opiniões aparecem aqui." />
                @endforelse
                {{ $reviews->fragment('avaliacoes')->links() }}
            </section>
        </div>

        <aside class="stack sticky" style="gap:var(--s-5)">
            @if($count)
                <div class="panel">
                    <h3>Distribuição das notas</h3>
                    @php $max = max(1, max($distribution)); @endphp
                    <div class="bars" role="img" aria-label="Distribuição das notas de 0,5 a 5">
                        @foreach($distribution as $note => $qtd)
                            <div class="bar" title="{{ $qtd }} × {{ $note }}"><i style="height:{{ $qtd ? max(4, $qtd / $max * 100) : 0 }}%"></i><span>{{ rtrim(rtrim($note, '0'), '.') }}</span></div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="panel">
                <h3>Informações</h3>
                <dl style="margin:0;display:grid;grid-template-columns:auto 1fr;gap:8px 16px;font-size:.9rem">
                    <dt class="muted">Tipo</dt><dd style="margin:0">{{ $album->typeLabel() }}</dd>
                    @if($album->release_date)<dt class="muted">Lançamento</dt><dd style="margin:0">{{ $album->release_date->format('d/m/Y') }}</dd>@elseif($album->release_year)<dt class="muted">Ano</dt><dd style="margin:0">{{ $album->release_year }}</dd>@endif
                    @if($album->label)<dt class="muted">Gravadora</dt><dd style="margin:0">{{ $album->label }}</dd>@endif
                    @if($album->upc)<dt class="muted">UPC</dt><dd style="margin:0">{{ $album->upc }}</dd>@endif
                </dl>
                @if($album->externalIdentifiers->isNotEmpty())
                    <div class="chips" style="margin-top:var(--s-4)">
                        @foreach($album->externalIdentifiers as $ext)@if($ext->url)<a class="chip" href="{{ $ext->url }}" target="_blank" rel="noopener noreferrer">{{ ucfirst($ext->source) }} <x-icon name="external" width="13" height="13" style="margin-left:6px" /></a>@endif @endforeach
                    </div>
                @endif
                <p class="hint" style="margin-top:var(--s-3)">Metadados e capas fornecidos por {{ $album->externalIdentifiers->pluck('source')->map(fn ($s) => ucfirst($s))->unique()->join(', ', ' e ') ?: 'fontes públicas' }}.</p>
            </div>
            @if($lists->isNotEmpty())
                <div class="panel"><h3>Em listas</h3><div class="stack" style="gap:8px">@foreach($lists as $l)<a class="link" href="{{ $l->url() }}">{{ $l->title }} <span class="muted">· {{ '@'.$l->user->username }}</span></a>@endforeach</div></div>
            @endif
        </aside>
    </div>

    @if($related->isNotEmpty())
        <x-section title="Mais de {{ $album->artists->first()?->name }}"><div class="rail">@foreach($related as $r)<x-album-card :album="$r" />@endforeach</div></x-section>
    @endif
    @if($sameGenre->isNotEmpty())
        <x-section title="No mesmo gênero"><div class="rail">@foreach($sameGenre as $r)<x-album-card :album="$r" />@endforeach</div></x-section>
    @endif
</div>
@endsection
