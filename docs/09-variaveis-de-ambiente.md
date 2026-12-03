# 9. Variáveis de ambiente

Última atualização: 2026-12-03.

Use `.env.example` como catálogo. Documentam-se nomes, nunca valores secretos.

| Grupo | Variáveis |
|---|---|
| Aplicação | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, locales |
| Logs | `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` |
| Banco | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` |
| Sessão/cache/fila | `SESSION_DRIVER`, `SESSION_LIFETIME`, `CACHE_STORE`, `CACHE_PREFIX`, `QUEUE_CONNECTION` |
| Arquivos/frontend | `FILESYSTEM_DISK`, `VITE_APP_NAME` |
| Música | `MUSIC_COUNTRY`, `DEEZER_ENABLED`, `ITUNES_ENABLED`, `MUSICBRAINZ_ENABLED`, `WIKIPEDIA_ENABLED`, `MUSICBRAINZ_USER_AGENT`, `MUSICBRAINZ_ENRICH` |
| Spotify | `SPOTIFY_CLIENT_ID`, `SPOTIFY_CLIENT_SECRET`, `SPOTIFY_REDIRECT_URI` |
| Demo | `DEMO_PROFILE_USERNAME`, somente local/testing |

Produção deve usar APP_KEY forte, `APP_DEBUG=false`, APP_URL correta, PostgreSQL com SSL, sessão/cache compatíveis e redirect Spotify cadastrado exatamente. Após alteração de configuração em container, recrie caches Laravel.
