# Track Score

> Your music, your history, your perspective.

Plataforma para registrar o que você ouve: avaliar álbuns e faixas (0 a 5, passos de 0,5), manter uma biblioteca,
favoritos, listas públicas, seguir outras pessoas, ver estatísticas e uma retrospectiva anual.
Laravel 12, PHP 8.2+, SQLite, Blade e CSS puro (Vite).

## Rodar localmente

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build        # ou `npm run dev`
php artisan serve    # http://127.0.0.1:8000
```

A busca e o catálogo usam Deezer, iTunes, MusicBrainz e Wikipedia, que não exigem chave.
O Spotify é opcional (variáveis `SPOTIFY_*` no `.env`). Detalhes e resultados de testes reais em [docs/api-audit.md](docs/api-audit.md).

## Comandos úteis

| Comando | Para quê |
|---|---|
| `php artisan test` | Roda a suíte (68 testes; APIs externas são sempre simuladas) |
| `php artisan catalog:audit` | Testa as fontes musicais com requisições reais |
| `php artisan queue:work` | Processa o enriquecimento do MusicBrainz, se `QUEUE_CONNECTION=database` |

## Estrutura

- `app/Services/Music/` — camada de fontes (`MusicManager`, providers, importador do catálogo, deduplicação)
- `app/Support/Music/` — normalização de títulos/edições e de capas
- `config/music.php` — fontes ligadas, limites, TTL de cache
- `database/migrations/2026_12_02_000001_expand_catalog_and_social.php` — migração aditiva e reversível

## Migração e dados antigos

A migração de expansão só **adiciona** tabelas e colunas. Avaliações antigas na escala 0–10 são convertidas para 0–5
e o valor original fica em `reviews.legacy_rating`. `php artisan migrate:rollback` desfaz a migração.
Faça um backup do arquivo SQLite antes de migrar um banco real (`database/database.sqlite`).
O código PHP antigo (pré-Laravel) está preservado em `legacy-php/`.

## Segurança

Credenciais só em variáveis de ambiente. Tokens do Spotify ficam criptografados no banco e nunca vão ao navegador.
Login, cadastro, recuperação de senha e ações sociais têm limite de requisições. Edição e exclusão passam por policies.
