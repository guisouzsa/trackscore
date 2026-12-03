# 5. Banco de dados

Última atualização: 2026-12-03.

O Laravel usa SQLite por padrão e pode usar PostgreSQL via `DB_CONNECTION=pgsql`. As migrations são a fonte de verdade do esquema.

```mermaid
erDiagram
  USERS ||--o{ REVIEWS : cria
  USERS ||--o{ LIBRARY_ENTRIES : possui
  USERS ||--o{ MUSIC_LISTS : cria
  USERS ||--o{ COLLAGES : cria
  USERS ||--o{ USER_IMAGES : possui
  ALBUMS ||--o{ REVIEWS : recebe
  ALBUMS ||--o{ TRACKS : contem
  TRACKS ||--o{ TRACK_REVIEWS : recebe
  USERS ||--o{ SPOTIFY_CONNECTIONS : conecta
```

## Famílias

- Laravel: `users`, tokens de senha, `sessions`, `cache`, `jobs` e falhas.
- Catálogo: `artists`, `albums`, `tracks`, `genres`, associações e identificadores externos.
- Uso musical: reviews, biblioteca, favoritos e relações de catálogo.
- Social: atividades, comentários, curtidas, follows, notificações, listas e itens.
- Perfil/integrations: `user_images`, preferências de cartões, `spotify_connections` e histórico de busca.
- Colagens: `collages`, com JSON de configuração e itens referenciados.

As migrations de 2026 adicionam esquema social, faixas, perfis, Spotify, índices, RLS PostgreSQL, cartões, colagens, URLs e imagens. A migration de RLS habilita RLS, mas não cria policies no repositório.

`php artisan migrate` aplica alterações; `php artisan migrate:status` audita o estado. `php artisan trackscore:copy-data --dry-run` existe para inspeção de cópia SQLite/PostgreSQL. Não copie dados em produção sem backup e rollback.
