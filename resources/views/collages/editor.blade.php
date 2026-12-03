@extends('layouts.app')
@section('title', 'Editar colagem')
@push('head') @vite(['resources/js/collage.js']) <script>window.__collage = @json($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);</script> @endpush
@php
    $sp = $payload['sources']['spotify']; $lists = $payload['sources']['lists']; $n = $payload['sources']['counts'];
    $seg = fn ($k, $opts) => collect($opts)->map(fn ($l, $v) => '<button type="button" data-k="'.$k.'" data-v="'.$v.'" aria-pressed="false">'.$l.'</button>')->implode('');
    $chk = fn ($k, $l, $need = '') => '<label class="toggle" '.($need ? 'data-need="'.$need.'"' : '').'><input type="checkbox" data-k="'.$k.'"> '.$l.'</label>';
    $range = fn ($id, $k, $label, $min, $max, $unit = '') => '<div class="crow"><label for="'.$id.'">'.$label.' <output></output></label><input id="'.$id.'" type="range" min="'.$min.'" max="'.$max.'" data-k="'.$k.'" '.($unit ? 'data-unit="'.$unit.'"' : '').'></div>';
    $src = fn ($s, $label, $limit, $count, $extra = '') => '<button type="button" class="srcbtn" data-source="'.$s.'" data-limit="'.$limit.'" '.($count === 0 ? 'data-empty-src' : '').'><b>'.$label.'</b><small>'.($count === null ? ($s === 'ts.highlights' ? 'até 4 álbuns em destaque' : 'dados do Spotify') : ($count === 0 ? 'nenhum registro ainda' : $count.' na sua conta')).'</small></button>';
@endphp
@section('content')
<div class="container page col-page">
    <div class="col-head">
        <div class="col-title"><label class="sr-only" for="c-title">Título da colagem</label><input id="c-title" class="input" data-k="title" maxlength="80" placeholder="Título da colagem"></div>
        <div class="col-actions">
            <span class="col-state" data-state role="status" aria-live="polite"></span>
            <button type="button" class="btn btn-ghost btn-sm" data-act="undo" disabled>Desfazer</button>
            <button type="button" class="btn btn-ghost btn-sm" data-act="redo" disabled>Refazer</button>
            <button type="button" class="btn btn-ghost btn-sm" data-act="reset">Restaurar aparência</button>
            <button type="button" class="btn btn-primary btn-sm" data-act="save" disabled>Salvar</button>
        </div>
    </div>

    <div class="col-shell">
        <section class="col-preview" aria-label="Prévia da colagem">
            <div class="col-kind"><span data-kind></span>
                <div class="seg fmt" role="group" aria-label="Formato da imagem">
                    <button type="button" data-aspect="story" aria-pressed="true">Story 9:16</button>
                    <button type="button" data-aspect="portrait" aria-pressed="false">Post 4:5</button>
                    <button type="button" data-aspect="square" aria-pressed="false">Quadrado</button>
                </div></div>
            <div class="col-canvas-wrap"><canvas class="col-canvas" data-canvas width="1080" height="1920" aria-label="Prévia da colagem. Arraste as capas para reposicioná-las."></canvas></div>
            <p class="hint">Arraste uma capa para movê-la: a colagem passa ao modo livre.</p>
        </section>

        <div class="col-side">
            <nav class="steps" role="tablist" aria-label="Etapas">
                @foreach(['1' => 'Conteúdo', '2' => 'Modelo', '3' => 'Personalizar', '4' => 'Aparência', '5' => 'Exportar'] as $i => $l)
                    <button type="button" role="tab" data-step-btn="{{ $i }}" aria-selected="{{ $i === '1' ? 'true' : 'false' }}"><i>{{ $i }}</i><span>{{ $l }}</span></button>
                @endforeach
            </nav>

            <div class="col-panel" data-panel-scroll>
                {{-- 1. CONTEÚDO --}}
                <section data-step="1">
                    <h2>1 · Escolher conteúdo</h2>
                    <p class="hint">Cada fonte vem de um lugar diferente. Você pode usar só uma ou misturar as duas.</p>
                    <div class="seg mode" role="radiogroup" aria-label="Ao escolher uma fonte">
                        <label><input type="radio" name="mode" value="add" data-mode checked> Adicionar aos itens atuais</label>
                        <label><input type="radio" name="mode" value="replace" data-mode> Substituir</label>
                    </div>
                    <p class="hint" data-src-note role="status" aria-live="polite"></p>

                    <div class="srcgroup ts"><h3><i class="src src-ts">Track Score</i> Seus registros no Track Score</h3>
                        <div class="srcgrid">
                            {!! $src('ts.fav_albums', 'Álbuns favoritos', 12, $n['favAlbums']) !!}
                            {!! $src('ts.highlights', 'Destaques musicais', 4, null) !!}
                            {!! $src('ts.top_reviews', 'Melhores avaliações', 12, $n['reviews']) !!}
                            {!! $src('ts.library', 'Biblioteca (ouvidos)', 16, $n['library']) !!}
                            {!! $src('ts.fav_artists', 'Artistas favoritos', 9, $n['favArtists']) !!}
                            {!! $src('ts.fav_tracks', 'Músicas favoritas', 9, $n['favTracks']) !!}
                            {!! $src('ts.track_reviews', 'Avaliações de músicas', 9, $n['trackReviews']) !!}
                        </div>
                        @if($lists)
                            <div class="listpick"><label for="lp" class="sr-only">Lista</label><select id="lp" class="select" data-list-pick>@foreach($lists as $l)<option value="{{ $l['id'] }}">{{ $l['title'] }} ({{ $l['count'] }})</option>@endforeach</select>
                                <button type="button" class="btn btn-ghost btn-sm" data-source="ts.list" data-limit="20">Usar lista</button></div>
                        @endif
                    </div>

                    <div class="srcgroup sp"><h3><i class="src src-sp">Spotify</i> Dados de escuta do Spotify</h3>
                        @if($sp['connected'])
                            <div class="crow"><label for="rg">Período</label><select id="rg" class="select" data-range>@foreach($sp['ranges'] as $v => $l)<option value="{{ $v }}" @selected($v === 'medium_term')>{{ $l }}</option>@endforeach</select></div>
                            <div class="srcgrid">
                                {!! $src('sp.artists', 'Artistas mais ouvidos', 10, null) !!}
                                {!! $src('sp.tracks', 'Músicas mais ouvidas', 10, null) !!}
                            </div>
                            <p class="hint">O Spotify não informa álbuns mais ouvidos nem minutos por item; por isso não há essas opções. Os períodos acima são os que a API oferece.</p>
                        @else
                            <p class="hint">O Spotify não está conectado. Você pode criar colagens só com o Track Score, ou conectar para usar artistas e músicas mais ouvidos.</p>
                            <a class="btn btn-ghost btn-sm" href="{{ $sp['connectUrl'] }}">Conectar Spotify</a>
                        @endif
                    </div>

                    <div class="srcgroup mix"><h3><i class="src src-mix">Misto</i> Combinar as duas origens</h3>
                        <p class="hint">Adicione algo de cada fonte acima na mesma colagem. Cada item mantém a origem e pode exibir um selo (“Track Score” ou “Spotify”), então uma nota sua nunca é confundida com um dado do Spotify.</p></div>

                    <h3 class="sub">Itens da colagem <span class="opt" data-count>0/40</span></h3>
                    <ol class="col-items" data-items></ol>
                    <p class="hint" data-empty hidden>Nada ainda. Use as fontes acima ou busque um álbum abaixo.</p>
                    <details class="adv"><summary>Buscar álbum específico</summary>
                        <label class="sr-only" for="c-q">Buscar na biblioteca</label>
                        <input id="c-q" class="input" type="search" data-q placeholder="Buscar por título…">
                        <p class="hint" data-search-state role="status"></p>
                        <ul class="col-items results" data-results></ul>
                        <button type="button" class="btn btn-ghost btn-sm" data-more hidden>Carregar mais</button></details>
                    <div class="step-nav"><button type="button" class="btn btn-primary btn-sm" data-goto="2">Escolher modelo →</button></div>
                </section>

                {{-- 2. MODELO --}}
                <section data-step="2" hidden>
                    <h2>2 · Escolher modelo</h2>
                    <p class="hint">Um modelo define layout, fundo e o que aparece, e carrega o conteúdo sugerido. Você ajusta tudo depois e pode desfazer.</p>
                    <div data-gallery></div>
                    <div class="step-nav"><button type="button" class="btn btn-primary btn-sm" data-goto="3">Personalizar →</button></div>
                </section>

                {{-- 3. PERSONALIZAR --}}
                <section data-step="3" hidden>
                    <h2>3 · Personalizar composição</h2>
                    <div class="grp"><h3>Disposição das capas</h3>
                        <div class="seg wrap">{!! $seg('config.layout', ['grid' => 'Grade', 'mosaic' => 'Mosaico', 'stack' => 'Pilha', 'overlap' => 'Sobreposto', 'editorial' => 'Editorial', 'asym' => 'Assimétrico', 'list' => 'Lista', 'split' => 'Dividido', 'freeform' => 'Livre']) !!}</div>
                        <div class="seg" style="margin-top:var(--s-2)">{!! $seg('config.align', ['left' => 'Texto à esquerda', 'center' => 'Texto centralizado']) !!}</div></div>

                    <div class="grp"><h3>Textos da colagem</h3>
                        <p class="hint">Cada texto tem o seu botão: desligue para ocultar da imagem sem apagar o que você escreveu.</p>
                        <div class="txt-opt">{!! $chk('config.show.title', 'Título') !!}<p class="hint">O texto do título é editado no campo no topo da página.</p></div>
                        <div class="txt-opt">{!! $chk('config.show.description', 'Descrição') !!}<div class="crow"><label class="sr-only" for="c-desc">Texto da descrição</label><textarea id="c-desc" class="textarea" rows="2" maxlength="200" data-k="description" placeholder="Escreva uma descrição (opcional)"></textarea></div></div>
                        {!! $chk('config.show.period', 'Período', 'period') !!}</div>

                    <div class="grp"><h3>Informações de cada item</h3>
                        {!! $chk('config.show.names', 'Mostrar <span data-names-label>nome</span>', 'any') !!}
                        {!! $chk('config.show.artists', 'Artista', 'album track') !!}
                        {!! $chk('config.show.pos', 'Posição', 'any') !!}
                        {!! $chk('config.show.rating', 'Nota (número)', 'rating') !!}
                        {!! $chk('config.show.stars', 'Estrelas da nota', 'rating') !!}
                        {!! $chk('config.show.origin', 'Origem (Track Score / Spotify)', 'any') !!}
                        <p class="hint" data-need="any" style="margin:0">Itens do Spotify não têm nota. Notas e estrelas só aparecem para o que você avaliou no Track Score.</p></div>

                    <div class="grp"><h3>Rodapé</h3>
                        {!! $chk('config.show.user', '@usuário') !!}{!! $chk('config.show.count', 'Quantidade de itens') !!}{!! $chk('config.show.date', 'Data') !!}{!! $chk('config.show.brand', 'Marca Track Score') !!}</div>

                    <div class="sel" data-selection hidden><b data-sel-name></b>
                        <label>Tamanho <input type="range" min="5" max="120" data-sel-size></label>
                        <label>Rotação <input type="range" min="-30" max="30" data-sel-rot></label>
                        <button type="button" class="btn-text" data-sel-front>Para frente</button><button type="button" class="btn-text" data-sel-back>Para trás</button><button type="button" class="btn-text" data-sel-remove>Remover</button></div>

                    <details class="adv"><summary>Controles avançados</summary>
                        {!! $range('r-gap', 'config.gap', 'Espaçamento', 0, 60) !!}{!! $range('r-size', 'config.size', 'Tamanho das capas', 50, 130, '%') !!}{!! $range('r-rot', 'config.rotation', 'Rotação', 0, 20, '°') !!}
                        <p class="hint">Para mover, girar ou trazer uma capa para frente, toque nela na prévia.</p></details>
                    <div class="step-nav"><button type="button" class="btn btn-primary btn-sm" data-goto="4">Aparência →</button></div>
                </section>

                {{-- 4. APARÊNCIA --}}
                <section data-step="4" hidden>
                    <h2>4 · Personalizar aparência</h2>
                    <p class="hint">Escolha o mais simples se preferir: fundo preto e só as capas.</p>
                    <div data-bgs></div>
                    <div class="grp" data-custom-colors hidden><h3>Cores</h3>
                        <div class="crow"><label for="cc1">Cor principal</label><input id="cc1" type="color" data-k="config.c1"></div>
                        <div class="crow" data-c2 hidden><label for="cc2">Segunda cor</label><input id="cc2" type="color" data-k="config.c2"></div>
                        <div class="crow" data-c2 hidden><label for="ci">Intensidade do gradiente <output></output></label><input id="ci" type="range" min="0" max="100" data-k="config.intensity"></div></div>
                    <div class="step-nav"><button type="button" class="btn btn-primary btn-sm" data-goto="5">Exportar →</button></div>
                </section>

                {{-- 5. EXPORTAR --}}
                <section data-step="5" hidden>
                    <h2>5 · Salvar e exportar</h2>
                    <div class="grp"><h3>Imagem</h3>
                        <div class="crow"><label for="ex-a">Formato</label><select id="ex-a" class="select" data-export-aspect><option value="story">Instagram Stories · 1080×1920</option><option value="portrait">Post vertical · 1080×1350</option><option value="square">Post quadrado · 1080×1080</option></select></div>
                        <div class="seg"><button type="button" data-act="download">Baixar PNG</button><button type="button" data-act="share">Compartilhar</button></div></div>
                    <div class="grp"><h3>Salvar e link</h3>
                        <button type="button" class="btn btn-primary btn-sm" data-act="save">Salvar colagem</button>
                        {!! $chk('isPublic', 'Link público (qualquer pessoa com o link vê)') !!}
                        <p class="hint">Sempre privada até você ligar isto e salvar. Em links públicos, itens do Spotify só aparecem se o seu Spotify estiver público no perfil, e notas só se suas avaliações forem públicas.</p>
                        <button type="button" class="btn btn-ghost btn-sm" data-act="copy">Copiar link</button>
                        <form method="POST" action="{{ route('collages.duplicate', $collage) }}" style="display:inline">@csrf<button type="submit" class="btn btn-ghost btn-sm">Duplicar</button></form>
                        <form method="POST" action="{{ route('collages.destroy', $collage) }}" style="display:inline" data-confirm="A colagem será excluída. Seus álbuns e dados não são afetados." data-confirm-title="Excluir colagem?">@csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">Excluir</button></form></div>
                </section>
            </div>
        </div>
    </div>
</div>
@endsection
