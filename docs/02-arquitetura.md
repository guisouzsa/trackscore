# 2. Arquitetura

Última atualização: 2026-12-03.

```mermaid
flowchart LR
  Browser[Browser] --> Routes[Rotas web]
  Routes --> Controllers[Controllers]
  Controllers --> Services[Services]
  Controllers --> Models[Eloquent Models]
  Services --> Providers[Provedores externos]
  Models --> DB[(SQLite ou PostgreSQL)]
  Browser --> Assets[Vite: CSS e JS]
```

## Camadas observadas

- `routes/web.php`: superfície HTTP, middleware, nomes e grupos de autenticação.
- `app/Http/Controllers`: coordenação de requisições e respostas.
- `app/Services/Music`: busca, importação, enriquecimento, cache, limites e circuit breaker.
- `app/Services/Spotify`: OAuth PKCE, refresh, snapshots e estatísticas.
- `app/Models`: persistência e relações Eloquent.
- `app/Policies` e middleware: autorização, rate limit e contexto de requisição.
- `resources/views`, `resources/css` e `resources/js`: apresentação e interações.

## Saúde

`/health/live` indica que o processo responde. `/health/ready` executa uma consulta simples ao banco e responde 503 quando o banco falha. O middleware de contexto adiciona `X-Request-ID` à resposta e `request_id` aos logs. `/up` também existe pelo bootstrap padrão do Laravel.

O `render.yaml` descreve serviço Docker no Render, health check em `/health/ready`, PostgreSQL/Supabase e deploy automático desabilitado. A imagem é criada pelo `Dockerfile`; o entrypoint pode executar migrações, caches e Apache.
