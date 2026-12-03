# Deploy no Render (Docker) + Supabase (PostgreSQL)

Arquivos: `Dockerfile`, `docker/entrypoint.sh`, `render.yaml`, `.dockerignore`.

## 1. Criar o serviço
1. No Render: **New → Blueprint** apontando para o repositório (usa o `render.yaml`) — ou **New → Web Service → Docker**.
2. Preencha as variáveis marcadas `sync: false`:
   - `APP_KEY` — gere com `php artisan key:generate --show` (formato `base64:...`).
   - `APP_URL` — `https://SEU-APP.onrender.com`
   - `DB_PASSWORD` — senha do banco no Supabase (Settings → Database).
   - `SPOTIFY_REDIRECT_URI` — `https://SEU-APP.onrender.com/spotify/retorno` (cadastre o mesmo endereço no painel do Spotify).
3. O health check do Render é `/health/ready`: responde `200` somente quando a aplicação consegue consultar o banco. O endpoint `/health/live` verifica apenas se o processo está respondendo.

## 2. Banco (Supabase)
- Conexão: **Session pooler** (porta 5432, `DB_SSLMODE=require`).
- Ao subir, o container roda `php artisan migrate --force` (desligue com `RUN_MIGRATIONS=false`).
- Uma migração só-Postgres liga **RLS** em todas as tabelas do schema `public`; o app conecta como `postgres` (não afetado) e a API pública do Supabase fica sem acesso. **Toda tabela nova criada depois também precisa de RLS.**

## 3. Copiar os dados do SQLite local (uma vez)
Com as variáveis `DB_*` do Supabase no seu `.env` local e o schema já migrado no destino:

```
php artisan migrate --database=pgsql --force
php artisan trackscore:copy-data --from=sqlite --to=pgsql --dry-run   # confere
php artisan trackscore:copy-data --from=sqlite --to=pgsql
```
O comando recusa gravar se o destino já tiver dados, roda em transação e confere as contagens. A origem não é alterada.

## 4. Limitações conhecidas
- **Fotos de perfil/banner** ficam em `public/uploads`. No plano free do Render o disco é apagado a cada deploy; para persistir use um disco (plano pago, bloco `disk` comentado no `render.yaml`) ou mova os envios para um storage externo.
- Notificações usam consulta leve (a cada ~30 s), não WebSocket/Supabase Realtime.
- A imagem Docker não foi construída/testada na máquina de desenvolvimento (Docker Desktop estava desligado).
