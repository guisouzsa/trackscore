@php
    $ranges = ['week' => 'Semanal'] + \App\Services\Spotify\SpotifyStats::RANGES;
    $range = in_array(request('periodo'), array_keys($ranges), true) ? request('periodo') : 'medium_term';
    $isWeek = $range === 'week';
@endphp
<x-section title="Spotify" sub="Dados de reprodução reais da conta conectada, separados das avaliações.">
@if($spotify === null)
    <div class="sp-block"><div class="sp-status"><div><strong>Conta não conectada</strong><p class="muted" style="font-size:.88rem">A integração é opcional e só lê seus artistas e músicas mais ouvidos.</p></div>
        @if($spotifyConfigured)<a class="btn btn-primary" href="{{ route('spotify.connect') }}">Conectar Spotify</a>@else<span class="tag">Indisponível neste servidor</span>@endif</div></div>
@else
    <div class="sp-block">
        <div class="sp-status"><div><span class="badge-spotify"><i></i> {{ $user->spotifyConnection->spotify_display_name ?? 'Conta conectada' }}</span>
            <p class="muted" style="font-size:.8rem;margin-top:6px">{{ $user->spotifyConnection->last_synced_at ? 'Última sincronização: '.$user->spotifyConnection->last_synced_at->translatedFormat('d/m/Y H:i') : 'Ainda não sincronizado' }}</p></div>
            @if($isMe)<div class="row"><form method="POST" action="{{ route('spotify.sync') }}">@csrf<button class="btn btn-ghost btn-sm" type="submit"><x-icon name="refresh" /> Sincronizar</button></form>
                <form method="POST" action="{{ route('spotify.disconnect') }}" data-confirm="Isto só encerra a conexão: os tokens guardados são apagados e as estatísticas do Spotify deixam de aparecer. Suas avaliações, favoritos, listas e biblioteca do Track Score não são afetados, e você pode reconectar quando quiser." data-confirm-title="Desconectar Spotify?" data-confirm-action="Desconectar">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Desconectar</button></form></div>@endif</div>
        @if($spotify['error'])
            <div class="alert err" style="margin-top:var(--s-4)" role="alert"><x-icon name="alert" /><span>{{ $spotify['error'] }}@if($isMe && $spotify['error_code'] === 'reauth') <a class="link" href="{{ route('spotify.connect') }}">Reconectar</a>@endif</span></div>
        @else
            <div class="chips" style="margin-top:var(--s-4)" role="group" aria-label="Período">@foreach($ranges as $k => $l)<a class="chip" href="{{ request()->fullUrlWithQuery(['periodo' => $k]) }}" aria-current="{{ $range === $k ? 'true' : 'false' }}">{{ $l }}</a>@endforeach</div>
            @if($isWeek)
                @php $w = $spotify['week'] ?? null; @endphp
                @if(! $w)
                    <p class="muted" style="margin-top:var(--s-4)">Clique em Sincronizar para carregar a semana.</p>
                @else
                    <p class="sp-note" style="margin-top:var(--s-3)"><strong>{{ $w['plays'] }}</strong> {{ $w['plays'] == 1 ? 'reprodução' : 'reproduções' }} nos últimos 7 dias @if($w['partial']) (parcial: o Spotify só informa as últimas 50 reproduções e elas não cobrem os 7 dias inteiros)@endif.</p>
                    <div class="sp-cols">
                        <div><h3 style="font-size:.95rem;margin-bottom:8px">Artistas da semana</h3><ol class="ranked">@forelse($w['artists'] as $a)<li><x-cover :src="$a['image']" :alt="$a['name']" :size="100" :round="true" /><div class="grow"><span class="t">{{ $a['name'] }}</span><span class="s">{{ $a['count'] }} {{ $a['count'] == 1 ? 'reprodução' : 'reproduções' }}</span></div></li>@empty<li class="muted">Nenhuma reprodução nos últimos 7 dias.</li>@endforelse</ol></div>
                        <div><h3 style="font-size:.95rem;margin-bottom:8px">Músicas da semana</h3><ol class="ranked">@forelse($w['tracks'] as $t)<li><x-cover :src="$t['image']" :alt="$t['name']" :size="100" /><div class="grow"><a class="t" href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ $t['name'] }}</a><span class="s">{{ $t['artist'] }} · {{ $t['count'] }}×</span></div></li>@empty<li class="muted">Nenhuma reprodução nos últimos 7 dias.</li>@endforelse</ol></div>
                    </div>
                @endif
            @else
            <div class="sp-cols">
                <div><h3 style="font-size:.95rem;margin-bottom:8px">Artistas mais ouvidos</h3><ol class="ranked">@forelse($spotify['ranges'][$range]['artists'] as $a)<li><x-cover :src="$a['image']" :alt="$a['name']" :size="100" :round="true" /><div class="grow"><a class="t" href="{{ $a['url'] }}" target="_blank" rel="noopener">{{ $a['name'] }}</a></div></li>@empty<li class="muted">Sem dados neste período.</li>@endforelse</ol></div>
                <div><h3 style="font-size:.95rem;margin-bottom:8px">Músicas mais ouvidas</h3><ol class="ranked">@forelse($spotify['ranges'][$range]['tracks'] as $t)<li><x-cover :src="$t['image']" :alt="$t['name']" :size="100" /><div class="grow"><a class="t" href="{{ $t['url'] }}" target="_blank" rel="noopener">{{ $t['name'] }}</a><span class="s">{{ $t['artist'] }}</span></div></li>@empty<li class="muted">Sem dados neste período.</li>@endforelse</ol></div>
                <div><h3 style="font-size:.95rem;margin-bottom:8px">Artistas mais presentes recentemente</h3><ol class="ranked">@forelse($spotify['recent_artists'] as $a)<li><div class="grow"><span class="t">{{ $a['name'] }}</span><span class="s">{{ $a['count'] }} {{ $a['count'] == 1 ? 'reprodução' : 'reproduções' }}</span></div></li>@empty<li class="muted">Sem histórico recente.</li>@endforelse</ol></div>
                <div><h3 style="font-size:.95rem;margin-bottom:8px">Histórico recente</h3><ol class="ranked">@forelse(array_slice($spotify['recent'], 0, 8) as $t)<li><x-cover :src="$t['image']" :alt="$t['name']" :size="100" /><div class="grow"><span class="t">{{ $t['name'] }}</span><span class="s">{{ $t['artist'] }}</span></div></li>@empty<li class="muted">Sem histórico recente.</li>@endforelse</ol></div>
            </div>
            @endif
            <p class="sp-note">“Mais presentes” considera só as últimas reproduções que o Spotify devolve (no máximo 50). O Spotify não fornece mais gêneros por artista, por isso não os exibimos.</p>
        @endif
    </div>
@endif
</x-section>