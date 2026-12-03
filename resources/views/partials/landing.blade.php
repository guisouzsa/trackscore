{{-- Landing para visitantes. Só usa dados reais: capas do catálogo musical e avaliações já publicadas. Sem números ou depoimentos inventados. --}}
@php
    $covers = array_slice($trending ?? [], 0, 8);
    $sample = ($reviews ?? collect())->first();
@endphp
<section class="lp-hero" aria-labelledby="lp-title">
    <div class="lp-copy">
        <p class="eyebrow">Track Score</p>
        <h1 id="lp-title">Seu diário musical, com a sua nota.</h1>
        <p class="lead">Avalie álbuns e músicas de 0 a 5 estrelas, guarde o que já ouviu e o que quer ouvir, monte listas e acompanhe o gosto de quem você segue.</p>
        <div class="lp-actions">
            <a class="btn btn-primary btn-lg" href="{{ route('register') }}">Criar conta grátis</a>
            <a class="btn btn-ghost btn-lg" href="{{ route('discover') }}">Explorar o catálogo</a>
        </div>
        <p class="lp-note">Grátis. Conectar o Spotify é opcional.</p>
    </div>
    @if(count($covers))
        <div class="lp-covers" aria-hidden="true">
            @foreach($covers as $a)<x-cover :src="$a['cover']" :size="250" alt="" />@endforeach
        </div>
    @endif
</section>

<section class="lp-steps" aria-label="Como funciona">
    <article>
        <span class="lp-icon"><x-icon name="star" /></span>
        <h2>Avalie do seu jeito</h2>
        <p>Só as estrelas, ou com comentário. Notas de 0,5 em 0,5, favoritos ilimitados e destaques para o que define você.</p>
    </article>
    <article>
        <span class="lp-icon"><x-icon name="library" /></span>
        <h2>Monte sua estante</h2>
        <p>Ouvidos, quero ouvir, ouvindo e abandonados. Tudo organizado no seu perfil, com filtros e ordenação.</p>
    </article>
    <article>
        <span class="lp-icon"><x-icon name="users" /></span>
        <h2>Compartilhe e descubra</h2>
        <p>Siga pessoas, comente avaliações, crie listas e veja o que a comunidade anda ouvindo.</p>
    </article>
</section>

@if($sample)
    <section class="lp-show" aria-labelledby="lp-show-title">
        <div class="lp-show-copy">
            <h2 id="lp-show-title">Avaliações que contam uma história</h2>
            <p>É assim que uma avaliação aparece na comunidade: capa, nota, comentário e quem escreveu. Este exemplo é uma avaliação real publicada no Track Score.</p>
            <a class="link" href="{{ route('community') }}">Ver a comunidade</a>
        </div>
        <div class="review-card lp-sample">
            <a href="{{ route('albums.show', $sample->album->slug) }}"><x-cover :src="$sample->album->cover_url" :alt="$sample->album->title" :size="250" /></a>
            <div style="min-width:0">
                <div class="review-head"><a href="{{ route('profile.show', $sample->user->username) }}"><strong>{{ $sample->user->shownName() }}</strong></a><x-stars :value="$sample->rating" :size="14" /></div>
                <div class="muted" style="font-size:.85rem"><a class="link" href="{{ route('albums.show', $sample->album->slug) }}">{{ $sample->album->title }}</a> · {{ $sample->album->artists->pluck('name')->join(', ') }}</div>
                @if($sample->body)<p class="text-2 clamp-3" style="margin-top:6px">{{ $sample->body }}</p>@endif
            </div>
        </div>
    </section>
@endif

<section class="lp-spotify">
    <div>
        <h2>Conecte o Spotify, se quiser</h2>
        <p>Veja o que você está ouvindo agora e seus artistas e músicas mais ouvidos. Os dados de reprodução ficam separados das suas avaliações e só você os vê, a menos que decida mostrar.</p>
    </div>
    <a class="btn btn-light" href="{{ route('register') }}">Começar agora</a>
</section>
