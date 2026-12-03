@extends('layouts.app')
@section('title', 'Editar perfil')
@push('head') @vite(['resources/js/profile-edit.js']) @endpush
@section('content')
@php
    $privacy = array_merge(\App\Models\User::PRIVACY_DEFAULTS, $user->privacy ?? []);
    $accentNow = old('accent', $user->accent);
    $links = old('links', $user->links ?? []);
@endphp
<div class="container page pe" data-pe>
    <div class="page-head">
        <div><p class="eyebrow">Conta</p><h1>Editar perfil</h1></div>
        <a class="btn btn-ghost" href="{{ route('profile.show', $user->username) }}">Ver meu perfil</a>
    </div>

    <nav class="pe-nav" aria-label="Seções da edição">
        @foreach(['identidade' => 'Identidade', 'apresentacao' => 'Apresentação', 'aparencia' => 'Aparência', 'musica' => 'Música', 'privacidade' => 'Privacidade', 'conta' => 'Conta'] as $id => $label)
            <a href="#{{ $id }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="pe-grid">
        {{-- ---------------------------------------------------------------- prévia --}}
        <aside class="pe-preview" aria-label="Prévia do perfil">
            <p class="pe-kicker">Prévia · como o perfil aparece</p>
            <div class="pv" data-pv-root style="@if($accentNow && isset(\App\Models\User::ACCENTS[$accentNow]))--pv-accent:{{ \App\Models\User::ACCENTS[$accentNow] }}@endif">
                <div class="pv-banner @unless($user->banner_url) is-default @endunless" data-pv="banner" style="@if($user->banner_url)background-image:url('{{ $user->banner_url }}');@endif background-position:center {{ (int) old('banner_position', $user->banner_position ?? 50) }}%"></div>
                <div class="pv-body">
                    <span class="avatar pv-avatar" data-pv="avatar">@if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="">@else<span class="pv-initial">{{ $user->initials() }}</span>@endif</span>
                    <h2 data-pv="name">{{ old('display_name', $user->shownName()) }}</h2>
                    <p class="pv-user">@<span data-pv="username">{{ old('username', $user->username) }}</span> <span class="pv-lock" data-pv="private" @unless(old('is_private', $user->is_private)) hidden @endunless>· perfil privado</span></p>
                    <p class="pv-bio" data-pv="bio">{{ old('bio', $user->bio) }}</p>
                    <p class="pv-meta" data-pv="location" @if(! old('location', $user->location)) hidden @endif>{{ old('location', $user->location) }}</p>
                </div>
            </div>
            <p class="hint" style="margin-top:var(--s-2)">A prévia muda enquanto você edita. Nada é salvo até você clicar em Salvar.</p>
        </aside>

        {{-- ---------------------------------------------------------------- formulário --}}
        <div class="pe-main">
            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" id="pe-form" novalidate data-pe-form>
                @csrf @method('PUT')
                <input type="hidden" name="remove_avatar" value="" data-remove="avatar">
                <input type="hidden" name="remove_banner" value="" data-remove="banner">

                <section class="pe-sec" id="identidade" aria-labelledby="h-id">
                    <header><h2 id="h-id">Identidade</h2><p>Como as pessoas encontram e reconhecem você.</p></header>

                    <div class="pick pick-avatar" data-pick="avatar" data-original="{{ $user->avatar_url }}" data-max-mb="2">
                        <span class="avatar lg" data-pick-thumb>@if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="Foto de perfil atual">@else<x-avatar :user="$user" class="lg" />@endif</span>
                        <div class="pick-body">
                            <strong>Foto de perfil</strong>
                            <span class="hint">JPG, PNG ou WebP. A imagem é ajustada para um quadrado e reduzida antes do envio.</span>
                            <div class="pick-actions">
                                <button type="button" class="btn-soft" data-pick-open><x-icon name="edit" /> <span data-pick-label>{{ $user->avatar_url ? 'Substituir foto' : 'Escolher foto' }}</span></button>
                                <button type="button" class="btn-text" data-pick-remove @unless($user->avatar_url) hidden @endunless>Remover</button>
                                <button type="button" class="btn-text" data-pick-undo hidden>Desfazer</button>
                            </div>
                            <span class="pick-state" data-pick-state role="status" aria-live="polite"></span>
                            <span class="error-text" data-pick-error role="alert">@error('avatar'){{ $message }}@enderror</span>
                        </div>
                        <input class="sr-only" type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp" tabindex="-1" aria-label="Arquivo da foto de perfil">
                    </div>

                    <div class="form-row">
                        <div class="field"><label for="display_name">Nome de exibição</label><input class="input @error('display_name') is-invalid @enderror" id="display_name" name="display_name" value="{{ old('display_name', $user->shownName()) }}" maxlength="60" required autocomplete="name">@error('display_name')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="username">Nome de usuário</label>
                            <div class="input-prefix"><span aria-hidden="true">@</span><input class="input @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username', $user->username) }}" maxlength="30" required autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="username-msg" data-username-check="{{ route('username.check') }}" data-current="{{ $user->username }}"></div>
                            <span class="hint" id="username-msg" data-username-msg>Seu endereço: {{ '/@'.$user->username }}</span>
                            @if($lock = $user->usernameLockedUntil())<span class="hint">Nova troca liberada em {{ $lock->format('d/m/Y') }}.</span>@endif
                            @error('username')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                    </div>
                </section>

                <section class="pe-sec" id="apresentacao" aria-labelledby="h-ap">
                    <header><h2 id="h-ap">Apresentação</h2><p>O que aparece na parte de cima do seu perfil.</p></header>
                    <div class="field"><div class="label-row"><label for="bio">Biografia</label><span class="hint" id="bio-count" aria-live="off"></span></div>
                        <textarea class="textarea @error('bio') is-invalid @enderror" id="bio" name="bio" rows="4" maxlength="300" data-count="#bio-count" placeholder="Fale do que você escuta, de um disco que te marcou…">{{ old('bio', $user->bio) }}</textarea>@error('bio')<span class="error-text" role="alert">{{ $message }}</span>@enderror
                        <span class="hint">Quebras de linha são mantidas.</span></div>
                    <div class="field"><label for="location">Localização <span class="opt">opcional</span></label><input class="input" id="location" name="location" maxlength="80" value="{{ old('location', $user->location) }}" placeholder="Cidade, País" autocomplete="address-level2">@error('location')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                    <div class="field"><span class="label">Links <span class="opt">até 5, opcionais</span></span>
                        <div class="link-rows">
                            @for($i = 0; $i < 5; $i++)
                                <div class="pair"><input class="input" name="links[{{ $i }}][label]" maxlength="30" placeholder="Nome (Instagram…)" value="{{ $links[$i]['label'] ?? '' }}" aria-label="Nome do link {{ $i + 1 }}"><input class="input" type="url" name="links[{{ $i }}][url]" maxlength="200" inputmode="url" placeholder="https://…" value="{{ $links[$i]['url'] ?? '' }}" aria-label="Endereço do link {{ $i + 1 }}"></div>
                            @endfor
                        </div>
                        @error('links.*.url')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                </section>

                <section class="pe-sec" id="aparencia" aria-labelledby="h-aa">
                    <header><h2 id="h-aa">Aparência</h2><p>Banner e cor de destaque do seu perfil.</p></header>
                    <div class="pick pick-banner" data-pick="banner" data-original="{{ $user->banner_url }}" data-max-mb="4">
                        <div class="banner-stage" data-banner-stage style="@if($user->banner_url)background-image:url('{{ $user->banner_url }}');@endif background-position:center {{ (int) old('banner_position', $user->banner_position ?? 50) }}%" @unless($user->banner_url) data-empty @endunless>
                            <span class="banner-empty">Sem banner — o perfil usa a capa padrão</span>
                            <span class="banner-tip" data-banner-tip hidden>Arraste para cima ou para baixo para enquadrar</span>
                        </div>
                        <div class="pick-body">
                            <div class="pick-actions">
                                <button type="button" class="btn-soft" data-pick-open><x-icon name="edit" /> <span data-pick-label>{{ $user->banner_url ? 'Trocar banner' : 'Escolher banner' }}</span></button>
                                <button type="button" class="btn-text" data-pick-remove @unless($user->banner_url) hidden @endunless>Remover (voltar ao padrão)</button>
                                <button type="button" class="btn-text" data-pick-undo hidden>Desfazer</button>
                            </div>
                            <span class="hint">Imagens largas (3:1) funcionam melhor. É reduzida antes do envio.</span>
                            <span class="pick-state" data-pick-state role="status" aria-live="polite"></span>
                            <span class="error-text" data-pick-error role="alert">@error('banner'){{ $message }}@enderror</span>
                            <div class="field" style="margin:var(--s-3) 0 0"><label for="banner_position">Enquadramento vertical</label><input type="range" id="banner_position" name="banner_position" min="0" max="100" value="{{ old('banner_position', $user->banner_position ?? 50) }}" data-banner-pos></div>
                        </div>
                        <input class="sr-only" type="file" id="banner" name="banner" accept="image/png,image/jpeg,image/webp" tabindex="-1" aria-label="Arquivo do banner">
                    </div>

                    <div class="field"><span class="label" id="accent-l">Cor de destaque</span>
                        <div class="swatches" role="radiogroup" aria-labelledby="accent-l">
                            <label class="swatch" title="Padrão"><input type="radio" name="accent" value="" data-hex="" @checked(! $accentNow)><span style="--c:#3f6489"></span></label>
                            @foreach(\App\Models\User::ACCENTS as $key => $hex)
                                <label class="swatch" title="{{ ucfirst($key) }}"><input type="radio" name="accent" value="{{ $key }}" data-hex="{{ $hex }}" @checked($accentNow === $key)><span style="--c:{{ $hex }}"></span></label>
                            @endforeach
                        </div>
                        <span class="hint">Aparece em links e detalhes do seu perfil. O texto continua legível em todas as cores.</span></div>
                </section>

                <section class="pe-sec" id="musica" aria-labelledby="h-mu">
                    <header><h2 id="h-mu">Música</h2><p>O que fica em destaque no seu perfil.</p></header>
                    <ul class="pe-list">
                        <li><div><strong>Álbuns em destaque</strong><span class="hint">Escolha na página de cada álbum, no botão de destaque. Os favoritos e destaques aparecem na Visão geral.</span></div><a class="btn btn-ghost btn-sm" href="{{ route('profile.tab', [$user->username, 'favoritos']) }}">Abrir favoritos</a></li>
                        <li><div><strong>Listas</strong><span class="hint">Crie e organize suas listas; as públicas aparecem no perfil.</span></div><a class="btn btn-ghost btn-sm" href="{{ route('profile.tab', [$user->username, 'listas']) }}">Abrir listas</a></li>
                    </ul>
                </section>

                <section class="pe-sec" id="privacidade" aria-labelledby="h-pr">
                    <header><h2 id="h-pr">Privacidade</h2><p>Quem pode ver o quê.</p></header>
                    <label class="check check-card"><input type="checkbox" name="is_private" value="1" data-private @checked(old('is_private', $user->is_private))> <span><strong>Perfil privado</strong><span class="hint">Só quem você segue de volta vê seu conteúdo, e você some da busca de pessoas.</span></span></label>
                    <p class="label" style="margin:var(--s-4) 0 var(--s-2)">Mostrar publicamente</p>
                    <div class="pe-checks">
                        @foreach(['reviews' => 'Avaliações e músicas avaliadas', 'favorites' => 'Favoritos e destaques', 'library' => 'Biblioteca', 'lists' => 'Listas públicas', 'stats' => 'Nota média e estatísticas', 'activity' => 'Atividade recente', 'follows' => 'Seguidores e quem eu sigo', 'spotify' => 'Estatísticas do Spotify (se conectado)'] as $key => $label)
                            <label class="check"><input type="checkbox" name="privacy_{{ $key }}" value="1" @checked(old('privacy_'.$key, $privacy[$key]))> {{ $label }}</label>
                        @endforeach
                    </div>
                </section>

                <div class="pe-bar" data-pe-bar role="region" aria-label="Salvar alterações">
                    <span class="pe-bar-msg" data-pe-msg>Sem alterações</span>
                    <button type="button" class="btn btn-ghost btn-sm" data-pe-discard disabled>Descartar</button>
                    <a class="btn btn-light btn-sm" href="{{ route('profile.show', $user->username) }}">Cancelar</a>
                    <button class="btn btn-primary btn-sm" type="submit" data-pe-save disabled>Salvar alterações</button>
                </div>
            </form>

            <section class="pe-sec" id="conta" aria-labelledby="h-co">
                <header><h2 id="h-co">Conta</h2><p>Senha e integrações.</p></header>
                <form method="POST" action="{{ route('settings.password') }}" novalidate data-guard="Senha">@csrf @method('PUT')
                    <div class="form-row">
                        <div class="field"><label for="current_password">Senha atual</label><input class="input @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" autocomplete="current-password" required>@error('current_password')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="password">Nova senha</label><input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>@error('password')<span class="error-text" role="alert">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="password_confirmation">Confirmar</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
                    </div>
                    <button class="btn btn-ghost" type="submit">Alterar senha</button>
                </form>
                <hr class="pe-hr">
                <h3 id="spotify" style="font-size:.95rem">Spotify <span class="opt">opcional</span></h3>
                <p class="text-2" style="font-size:.9rem;margin:var(--s-2) 0 var(--s-3)">Conecte para ver seus artistas e músicas mais ouvidos, com dados reais do Spotify separados das suas avaliações.</p>
                @if($user->spotifyConnection)
                    <form method="POST" action="{{ route('spotify.disconnect') }}" data-confirm="Isto só encerra a conexão: os tokens guardados são apagados e as estatísticas do Spotify deixam de aparecer. Suas avaliações, favoritos, listas e biblioteca do Track Score não são afetados, e você pode reconectar quando quiser." data-confirm-title="Desconectar Spotify?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Desconectar Spotify</button></form>
                @elseif($spotifyConfigured)
                    <a class="btn btn-ghost" href="{{ route('spotify.connect') }}">Conectar com Spotify</a>
                @else
                    <div class="alert info"><x-icon name="info" /><span>A integração ainda não foi configurada neste servidor.</span></div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
