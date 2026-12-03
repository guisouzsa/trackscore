@extends('layouts.app')
@section('title', 'Criar card — '.$card['title'])
@push('head')
    @vite(['resources/js/cards.js'])
    <script>window.__card = @json($card, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);</script>
@endpush
@section('content')
@php
    $seg = fn ($k, $opts) => collect($opts)->map(fn ($label, $v) => '<button type="button" data-k="'.$k.'" data-v="'.$v.'" aria-pressed="false">'.$label.'</button>')->implode('');
@endphp
<div class="container page cards-page">
    <div class="page-head">
        <div>
            <p class="eyebrow">Compartilhar</p>
            <h1>Criar card</h1>
            <p class="lead">{{ $card['title'] }} · {{ $card['artist'] }}. A imagem é montada no seu navegador e não fica guardada no servidor.</p>
        </div>
        <a class="btn btn-ghost" href="{{ $reviewUrl }}">Voltar à avaliação</a>
    </div>

    <div class="cards-grid">
        <div class="cards-stage">
            <div class="cards-canvas-wrap">
                <canvas class="cards-canvas" data-canvas width="1080" height="1920" role="img" aria-label="Pré-visualização do card"></canvas>
            </div>
            <p class="cards-status" data-status role="status" aria-live="polite"></p>
            <div class="cards-export">
                <button type="button" class="btn btn-primary" data-act="download"><x-icon name="arrow-down" /> Baixar PNG</button>
                <button type="button" class="btn btn-light" data-act="share"><x-icon name="share" /> Compartilhar</button>
                @if($publicLink)
                    <button type="button" class="btn btn-ghost" data-act="copy">Copiar link</button>
                @endif
            </div>
        </div>

        <div class="cards-panel">
            <section aria-labelledby="c-modelo">
                <h2 id="c-modelo">Modelo</h2>
                <div class="tpl-grid">
                    @foreach(['cinematic' => ['Cinematic', 'Capa grande, fundo desfocado'], 'editorial' => ['Editorial', 'Texto em destaque, fundo claro'], 'classic' => ['Clássico', 'Capa de um lado, dados do outro'], 'minimal' => ['Minimal', 'Poucos elementos, muito respiro']] as $key => [$name, $desc])
                        <button type="button" class="tpl" data-k="template" data-v="{{ $key }}" aria-pressed="false">
                            <span class="tpl-thumb {{ $key }}" aria-hidden="true"><i></i><i></i><i></i></span>
                            <span>{{ $name }}<br><small>{{ $desc }}</small></span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="c-formato">
                <h2 id="c-formato">Formato</h2>
                <div class="seg">{!! $seg('format', ['story' => 'Story 1080×1920', 'post' => 'Post 1080×1350', 'square' => 'Quadrado 1080×1080']) !!}</div>
            </section>

            <section aria-labelledby="c-fundo">
                <h2 id="c-fundo">Fundo</h2>
                <div class="seg">{!! $seg('bg', ['blur' => 'Capa desfocada', 'derived' => 'Cores da capa', 'gradient' => 'Degradê', 'dark' => 'Escuro', 'light' => 'Claro', 'solid' => 'Cor sólida']) !!}</div>
                <div class="crow" data-solid-row hidden style="margin-top:var(--s-3)">
                    <label for="c-solid">Cor do fundo</label>
                    <input id="c-solid" class="swatch" type="color" data-k="solid" value="#111111">
                </div>
            </section>

            <section aria-labelledby="c-capa">
                <h2 id="c-capa">Capa</h2>
                <div class="crow"><label for="c-size">Tamanho <output>78%</output></label><input id="c-size" type="range" min="40" max="100" step="2" data-k="coverSize"></div>
                <div class="crow"><span class="lbl">Alinhamento</span><div class="seg">{!! $seg('coverAlign', ['left' => 'Esquerda', 'center' => 'Centro']) !!}</div></div>
                <div class="crow"><span class="lbl">Cantos</span><div class="seg">{!! $seg('radius', ['0' => 'Retos', '12' => 'Suaves', '32' => 'Arredondados']) !!}</div></div>
                <label class="toggle"><input type="checkbox" data-k="shadow"> Sombra sob a capa</label>
            </section>

            <section aria-labelledby="c-texto">
                <h2 id="c-texto">Texto</h2>
                <div class="crow"><span class="lbl">Fonte</span><div class="seg">{!! $seg('font', ['sans' => 'Moderna', 'serif' => 'Serifada', 'neutral' => 'Neutra']) !!}</div></div>
                <div class="crow"><span class="lbl">Tamanho</span><div class="seg">{!! $seg('scale', ['90' => 'Menor', '100' => 'Padrão', '115' => 'Maior']) !!}</div></div>
                <div class="crow"><span class="lbl">Peso</span><div class="seg">{!! $seg('weight', ['regular' => 'Leve', 'bold' => 'Forte']) !!}</div></div>
                <div class="crow"><span class="lbl">Alinhamento</span><div class="seg">{!! $seg('align', ['left' => 'Esquerda', 'center' => 'Centro']) !!}</div></div>
            </section>

            <section aria-labelledby="c-nota">
                <h2 id="c-nota">Nota</h2>
                <div class="seg">{!! $seg('ratingStyle', ['both' => 'Número e estrelas', 'stars' => 'Estrelas', 'number' => 'Número', 'none' => 'Ocultar']) !!}</div>
            </section>

            <section aria-labelledby="c-info">
                <h2 id="c-info">Informações</h2>
                <label class="toggle"><input type="checkbox" data-k="showBody"> Trecho do comentário</label>
                @if($card['spoiler'])<p class="cards-note warn">Esta avaliação marca spoilers. O trecho começa desligado.</p>@endif
                @if(! trim($card['body']))<p class="cards-note">Esta avaliação não tem comentário.</p>@endif
                <label class="toggle"><input type="checkbox" data-k="showDate"> Data da avaliação</label>
                <label class="toggle"><input type="checkbox" data-k="showUser"> Nome e @usuário</label>
                <label class="toggle"><input type="checkbox" data-k="showBrand"> Marca Track Score</label>
            </section>

            <section aria-labelledby="c-prefs">
                <h2 id="c-prefs">Preferências</h2>
                <p class="cards-note" style="margin-bottom:var(--s-3)">Guarde estas escolhas para os próximos cards.</p>
                <div class="seg"><button type="button" data-act="save">Salvar preferências</button><button type="button" data-act="reset">Restaurar padrão</button></div>
                @unless($publicLink)<p class="cards-note" style="margin-top:var(--s-3)">O link público fica indisponível porque seu perfil não mostra avaliações a visitantes.</p>@endunless
            </section>
        </div>
    </div>
</div>
@endsection
