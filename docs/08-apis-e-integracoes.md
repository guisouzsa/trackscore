# 8. APIs e integrações

Última atualização: 2026-12-03.

| Integração | Uso | Credencial | Auditoria |
|---|---|---|---|
| Deezer | busca, detalhes, charts e capas | não | OK |
| iTunes | fallback de catálogo | não | OK |
| MusicBrainz | identificadores/enriquecimento | User-Agent | 503 na data registrada |
| Wikipedia | biografia | não | OK |
| Spotify | catálogo, OAuth e estatísticas | client id/secret conforme fluxo | código integrado; real não testado |
| Cover Art Archive | capa | não | não validada |

Detalhes de latência, respostas e limites estão em [`api-audit.md`](api-audit.md). Providers têm timeout, limite local, circuit breaker e cache conforme `config/music.php`.

O fluxo Spotify usa callback de `SPOTIFY_REDIRECT_URI`; PKCE reduz exposição do segredo no login. Não há uma API REST versionada separada: as rotas web são a superfície HTTP exposta.
