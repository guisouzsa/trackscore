<?php

return [
    // País (storefront) usado pelo iTunes.
    'country' => env('MUSIC_COUNTRY', 'BR'),

    // Cache (segundos)
    'ttl' => [
        'search' => 60 * 60 * 6,
        'detail' => 60 * 60 * 24,
        'chart' => 60 * 60 * 6,
        'suggest' => 60 * 30,
        'artist_bio' => 60 * 60 * 24 * 7,
    ],

    // Circuit breaker: após N falhas em 5 min, a fonte fica "em pausa" por N segundos.
    'breaker' => ['failures' => 3, 'pause' => 120],

    'providers' => [
        'deezer' => ['enabled' => env('DEEZER_ENABLED', true), 'timeout' => 6, 'per_minute' => 240],
        // A Apple documenta ~20 req/min por IP: ficamos abaixo.
        'itunes' => ['enabled' => env('ITUNES_ENABLED', true), 'timeout' => 6, 'per_minute' => 14],
        // MusicBrainz exige ~1 req/s e User-Agent identificável (MUSICBRAINZ_USER_AGENT).
        'musicbrainz' => ['enabled' => env('MUSICBRAINZ_ENABLED', true), 'timeout' => 8, 'per_minute' => 40],
        'wikipedia' => ['enabled' => env('WIKIPEDIA_ENABLED', true), 'timeout' => 5, 'per_minute' => 60],
        // Opcional: só ativa com credenciais. Veja docs/api-audit.md (modo de desenvolvimento restrito).
        'spotify' => [
            // 'enabled' = busca no catálogo (client credentials, exige secret). A conexão da conta do usuário usa PKCE e só precisa de client_id + redirect_uri.
            'enabled' => (bool) (env('SPOTIFY_CLIENT_ID') && env('SPOTIFY_CLIENT_SECRET')),
            'client_id' => env('SPOTIFY_CLIENT_ID'),
            'client_secret' => env('SPOTIFY_CLIENT_SECRET'),
            'redirect_uri' => env('SPOTIFY_REDIRECT_URI'),
            'timeout' => 6, 'per_minute' => 60,
        ],
    ],

    // Fontes consultadas para a busca unificada, em ordem de prioridade (primeira = preferida na mesclagem).
    'search_sources' => ['deezer', 'spotify'],
    // Fontes de reserva: só entram se as principais falharem ou retornarem pouco.
    'fallback_sources' => ['itunes', 'musicbrainz'],

    // Hosts de capa que o proxy de imagens do editor de cards pode buscar (sufixo de domínio).
    'image_hosts' => ['dzcdn.net', 'mzstatic.com', 'coverartarchive.org', 'archive.org', 'scdn.co'],

    'enrich_musicbrainz' => env('MUSICBRAINZ_ENRICH', true),
];
