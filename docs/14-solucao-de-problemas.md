# 14. Solução de problemas

Última atualização: 2026-12-03.

| Sintoma | Verificações |
|---|---|
| 500 | `storage/logs`, config local e permissões |
| health ready 503 | host/porta/SSL, credenciais e migrations |
| assets antigos | `npm.cmd run build` e cache do navegador |
| Spotify falha | client ID, redirect URI e dashboard |
| catálogo vazio | fonte habilitada, rede, User-Agent e circuit breaker |
| imagens somem no Render | disco efêmero, `user_images` e storage |
| fila parada | `QUEUE_CONNECTION`, jobs, worker e falhas |
| npm bloqueado | use `npm.cmd` no PowerShell |
| migration falha | backup, driver, ordem e logs |

Registre horário, rota, `X-Request-ID`, ambiente e erro sanitizado. Nunca cole tokens ou senhas.
