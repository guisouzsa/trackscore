# Track Score

> Sua música, seu histórico, sua perspectiva.

O **Track Score** é uma plataforma social de descoberta e registro musical. O sistema permite pesquisar artistas, álbuns e faixas, avaliar músicas, organizar uma biblioteca pessoal, criar listas, acompanhar outras pessoas, publicar atividades e consultar estatísticas do próprio histórico musical.

Este README é a visão geral do projeto. A documentação técnica detalhada está organizada em [`docs/README.md`](docs/README.md).

---

## Sumário

- [Sobre o sistema](#sobre-o-sistema)
- [Principais funcionalidades](#principais-funcionalidades)
- [Stack tecnológica](#stack-tecnológica)
- [Arquitetura](#arquitetura)
- [Estrutura do repositório](#estrutura-do-repositório)
- [Catálogo musical](#catálogo-musical)
- [Banco de dados](#banco-de-dados)
- [Autenticação e segurança](#autenticação-e-segurança)
- [Integração com Spotify](#integração-com-spotify)
- [Requisitos](#requisitos)
- [Instalação local](#instalação-local)
- [Configuração do ambiente](#configuração-do-ambiente)
- [Comandos úteis](#comandos-úteis)
- [Testes e validação](#testes-e-validação)
- [Docker e deploy](#docker-e-deploy)
- [Limitações conhecidas](#limitações-conhecidas)
- [Documentação complementar](#documentação-complementar)

---

## Sobre o sistema

O Track Score combina três áreas principais:

1. **Catálogo musical:** consulta e normalização de dados obtidos de provedores externos.
2. **Histórico pessoal:** avaliações, biblioteca, favoritos, listas e estatísticas.
3. **Comunidade:** perfis, seguidores, atividades, curtidas, comentários e notificações.

O projeto utiliza uma arquitetura monolítica Laravel. O backend entrega páginas Blade, processa as regras de negócio, conversa com o banco de dados e integra os provedores externos. CSS e JavaScript são compilados pelo Vite.

O sistema foi estruturado para funcionar localmente com SQLite e pode ser configurado para PostgreSQL, incluindo o PostgreSQL disponibilizado pelo Supabase.

---

## Principais funcionalidades

### Catálogo e descoberta

- Busca unificada de artistas, álbuns e faixas.
- Página de detalhes de artistas, álbuns e músicas.
- Descoberta de conteúdo musical.
- Identificadores externos e deduplicação de registros.
- Capas, metadados, gêneros, artistas relacionados e biografias quando disponíveis.
- Cache, timeout, rate limit e circuit breaker para provedores externos.

### Avaliações

- Avaliação de álbuns.
- Avaliação de faixas.
- Escala de 0 a 5 com passos de 0,5.
- Edição e remoção das próprias avaliações.
- Cartões visuais para compartilhamento de avaliações.
- Preferências visuais dos cartões.

### Biblioteca pessoal

- Adição e remoção de álbuns da biblioteca.
- Favoritos de álbuns, faixas e artistas.
- Destaque de favorito.
- Histórico de busca.
- Estatísticas e retrospectivas anuais.

### Listas

- Criação de listas musicais.
- Inclusão de álbuns, faixas e artistas.
- Ordenação e movimentação de itens.
- Listas públicas e privadas, conforme a regra do recurso.
- Curtidas e comentários em listas.

### Perfis e comunidade

- Cadastro, login e recuperação de senha.
- Username público e perfil acessível por `/@usuario`.
- Avatar e banner personalizados.
- Abas de avaliações, biblioteca, listas, atividade e conexões.
- Seguir e deixar de seguir usuários.
- Feed de atividades.
- Curtidas, comentários e notificações.
- Rotas antigas `/u/...` mantidas para redirecionamento compatível.

### Colagens

- Criação de colagens com referências de álbuns do catálogo.
- Configuração de layout, posições, escala, rotação, ordem e elementos visuais.
- Edição, duplicação, publicação e exclusão de colagens.
- Persistência da configuração em JSON no banco.

### Spotify

- Conexão opcional de uma conta Spotify.
- OAuth com PKCE.
- Refresh de tokens.
- Tokens armazenados de forma criptografada no backend.
- Sincronização e estatísticas do usuário.
- Consulta de itens reproduzidos, favoritos e dados disponíveis pela API.

---

## Stack tecnológica

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 12 |
| Linguagem | PHP 8.2+ |
| Frontend | Blade, CSS, JavaScript e Vite |
| Estilos | Tailwind CSS e folhas CSS do projeto |
| Banco local | SQLite |
| Banco de produção | PostgreSQL/Supabase |
| Servidor de produção | Apache dentro de container Docker |
| Assets | Node.js, npm e Vite |
| Testes | PHPUnit através do Laravel Test Runner |
| Catálogo | Deezer, iTunes, MusicBrainz e Wikipedia |
| Integração opcional | Spotify Web API |
| Hospedagem descrita | Render |

Dependências e scripts estão definidos em [`composer.json`](composer.json) e [`package.json`](package.json).

---

## Arquitetura

O fluxo principal da aplicação é:

```text
Navegador
   ↓
Rotas web
   ↓
Controllers
   ↓
Services e regras de negócio
   ├── Models Eloquent
   │      ↓
   │   SQLite/PostgreSQL
   └── Providers externos
          ├── Deezer
          ├── iTunes
          ├── MusicBrainz
          ├── Wikipedia
          └── Spotify
```

### Principais áreas do código

- `app/Http/Controllers/`: controllers HTTP.
- `app/Models/`: modelos Eloquent e relações.
- `app/Policies/`: regras de autorização.
- `app/Services/Music/`: busca, importação, enriquecimento e provedores musicais.
- `app/Services/Spotify/`: OAuth, tokens e estatísticas Spotify.
- `app/Support/`: normalização e utilitários de domínio.
- `database/migrations/`: evolução do esquema do banco.
- `database/seeders/`: dados iniciais e dados de demonstração.
- `resources/views/`: telas Blade.
- `resources/css/`: estilos do sistema.
- `resources/js/`: interações do navegador.
- `routes/web.php`: rotas públicas e autenticadas.
- `routes/console.php`: comandos e agendamentos.
- `tests/`: testes automatizados.

Os endpoints `/health/live` e `/health/ready` existem para observabilidade. O primeiro verifica a resposta do processo; o segundo verifica também a conexão com o banco. As requisições recebem um `X-Request-ID` para facilitar a correlação com logs.

---

## Estrutura do repositório

```text
app/                  Código da aplicação Laravel
bootstrap/             Inicialização do framework
config/                Configurações da aplicação
database/              Migrations, seeders e SQLite local
docker/                Scripts de inicialização do container
docs/                  Documentação técnica
legacy-php/            Código legado preservado
public/                Entrada pública e arquivos públicos
resources/             Views, CSS e JavaScript
routes/                Rotas HTTP e comandos
storage/               Logs, cache, sessões e arquivos locais
tests/                 Testes automatizados
Dockerfile             Imagem de produção
render.yaml            Configuração declarativa do Render
artisan                CLI do Laravel
composer.json          Dependências e scripts PHP
package.json            Dependências e scripts frontend
vite.config.js         Configuração do Vite
```

Arquivos locais como `.env`, `vendor/`, `node_modules/`, logs, banco SQLite e artefatos de build não devem ser versionados.

---

## Catálogo musical

O catálogo é obtido por uma camada de providers em `app/Services/Music/Providers/`. A ordem principal configurada é:

1. Deezer como fonte principal de busca e detalhes.
2. Spotify quando as credenciais e a configuração estiverem disponíveis.
3. iTunes e MusicBrainz como fontes de reserva.
4. Wikipedia para biografias de artistas.

Cada fonte pode ter:

- timeout próprio;
- limite de requisições por minuto;
- cache por tipo de consulta;
- circuit breaker após falhas consecutivas;
- tratamento de respostas inválidas;
- fallback para outra fonte.

As configurações ficam em [`config/music.php`](config/music.php). A auditoria com resultados reais está em [`docs/api-audit.md`](docs/api-audit.md).

Na auditoria registrada, Deezer, iTunes e Wikipedia responderam corretamente. MusicBrainz retornou HTTP 503 na data da auditoria. Spotify não foi validado com credenciais reais naquele ambiente.

---

## Banco de dados

O projeto possui migrations para:

- usuários, sessões, cache e jobs do Laravel;
- artistas, álbuns, faixas e gêneros;
- identificadores externos e tabelas de associação;
- avaliações de álbuns e faixas;
- biblioteca e favoritos;
- listas e itens de listas;
- atividades, follows, comentários, curtidas e notificações;
- usernames e personalização de perfis;
- conexões Spotify;
- preferências de cartões;
- colagens;
- imagens de avatar e banner;
- índices e recursos específicos de PostgreSQL.

### Comandos de banco

```bash
php artisan migrate
php artisan migrate:status
php artisan migrate:rollback
php artisan db:seed
```

O comando `trackscore:copy-data` foi criado para auxiliar a cópia ordenada de dados entre SQLite e PostgreSQL. Ele possui `--dry-run`; não execute uma cópia em produção sem backup, conferência de contagens e plano de recuperação.

No PostgreSQL, há migration que habilita Row Level Security (RLS). As policies efetivas do projeto remoto precisam ser conferidas no painel do Supabase; a ausência de policies no código não comprova o estado do banco remoto.

---

## Autenticação e segurança

O sistema usa autenticação baseada em sessão do Laravel e possui:

- login e cadastro;
- recuperação e redefinição de senha;
- proteção CSRF;
- validação de entrada;
- middleware `auth` para áreas privadas;
- policies para recursos do usuário;
- rate limit em login, cadastro, busca e ações sociais;
- tokens Spotify criptografados e ocultos do frontend;
- proxy de capas com hosts permitidos e validação de conteúdo;
- identificador de requisição para logs.

Boas práticas obrigatórias:

- nunca commitar `.env` ou credenciais;
- usar `APP_DEBUG=false` em produção;
- manter `APP_KEY` persistente e secreto;
- usar HTTPS;
- restringir credenciais de banco ao servidor;
- não expor chaves de serviço do Supabase ao navegador;
- revisar uploads e armazenamento persistente;
- rotacionar segredos se houver suspeita de exposição.

---

## Integração com Spotify

A integração é opcional e não impede o uso do catálogo principal. Para ativá-la, configure:

```dotenv
SPOTIFY_CLIENT_ID=
SPOTIFY_CLIENT_SECRET=
SPOTIFY_REDIRECT_URI=http://127.0.0.1:8000/spotify/retorno
```

O redirect URI precisa estar cadastrado exatamente no painel do aplicativo Spotify. Em modo de desenvolvimento, o Spotify pode limitar quais usuários podem autorizar o aplicativo.

O fluxo utiliza PKCE para conexão da conta e mantém tokens no backend. Não coloque `SPOTIFY_CLIENT_SECRET` em código frontend, Blade público ou variável `VITE_*`.

---

## Requisitos

- PHP 8.2 ou superior;
- Composer;
- Node.js e npm;
- extensão PDO SQLite para desenvolvimento com SQLite;
- extensões PHP compatíveis com Laravel;
- PostgreSQL/PDO PostgreSQL apenas quando o ambiente usar PostgreSQL;
- Docker somente para build/execução do container;
- acesso à internet para consultar providers externos.

---

## Instalação local

### 1. Instalar dependências PHP

```bash
composer install
```

### 2. Criar o ambiente local

PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Linux/macOS:

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Preparar o banco

Com a configuração padrão SQLite:

```bash
php artisan migrate
```

Se o arquivo SQLite não existir, crie `database/database.sqlite` antes da migration.

### 4. Instalar e compilar o frontend

```bash
npm install
npm run build
```

No PowerShell, se `npm.ps1` estiver bloqueado pela política de execução, use:

```powershell
npm.cmd run build
```

### 5. Iniciar a aplicação

```bash
php artisan serve
```

Acesse `http://127.0.0.1:8000`.

Durante o desenvolvimento, o script abaixo inicia os processos definidos pelo projeto:

```bash
composer run dev
```

---

## Configuração do ambiente

As principais variáveis são:

| Grupo | Variáveis |
|---|---|
| Aplicação | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` |
| Banco | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` |
| Sessão/cache/fila | `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` |
| Arquivos | `FILESYSTEM_DISK` |
| Providers | `MUSIC_COUNTRY`, `DEEZER_ENABLED`, `ITUNES_ENABLED`, `MUSICBRAINZ_ENABLED`, `WIKIPEDIA_ENABLED` |
| MusicBrainz | `MUSICBRAINZ_USER_AGENT`, `MUSICBRAINZ_ENRICH` |
| Spotify | `SPOTIFY_CLIENT_ID`, `SPOTIFY_CLIENT_SECRET`, `SPOTIFY_REDIRECT_URI` |
| Demonstração | `DEMO_PROFILE_USERNAME` |

Consulte [`docs/09-variaveis-de-ambiente.md`](docs/09-variaveis-de-ambiente.md) para a descrição operacional.

---

## Comandos úteis

| Comando | Finalidade |
|---|---|
| `php artisan serve` | Inicia o servidor local |
| `composer run dev` | Inicia servidor, fila, logs e Vite conforme o script do projeto |
| `php artisan test` | Executa a suíte automatizada |
| `php artisan route:list` | Lista as rotas registradas |
| `php artisan migrate:status` | Mostra migrations aplicadas e pendentes |
| `php artisan catalog:audit` | Faz auditoria real dos providers musicais |
| `php artisan queue:work` | Processa jobs quando a fila estiver configurada |
| `php artisan notifications:prune` | Limpa notificações antigas |
| `php artisan trackscore:copy-data --dry-run` | Simula cópia de dados entre bancos |
| `npm.cmd run build` | Compila assets no PowerShell |
| `npm run dev` | Executa Vite em modo de desenvolvimento |
| `composer validate --no-check-publish` | Valida o `composer.json` |

`catalog:audit` realiza chamadas reais e pode sofrer com indisponibilidade, rate limit ou alteração de resposta dos provedores.

---

## Dados de demonstração

Os seeders `GuiDemoSeeder` e `GuiPopulationSeeder` existem para cenários locais e de teste. Eles podem criar avaliações, biblioteca, atividades e outros dados de exemplo; o demo também pode consultar fontes externas.

Não execute seeders de demonstração em produção sem revisar previamente o código e o impacto no banco.

---

## Testes e validação

Comandos recomendados:

```bash
php artisan test
php artisan test --testsuite=Feature
composer validate --no-check-publish
npm.cmd run build
php artisan route:list --path=health
```

A última validação local registrada aprovou:

- 100 testes;
- 579 asserções;
- build Vite;
- validação do Composer;
- sintaxe dos componentes de saúde;
- rotas `/health/live` e `/health/ready`.

Essa contagem representa aquela execução e pode mudar conforme novos testes e funcionalidades sejam adicionados.

Não foram considerados validados automaticamente: painel real do Supabase, chamadas Spotify com credenciais reais, build final da imagem Docker e deploy efetivo no Render.

---

## Docker e deploy

O projeto possui [`Dockerfile`](Dockerfile), [`docker/entrypoint.sh`](docker/entrypoint.sh) e [`render.yaml`](render.yaml).

O container:

1. instala dependências Node;
2. compila CSS e JavaScript;
3. executa PHP 8.2 com Apache;
4. usa `public/` como document root;
5. instala suporte a PostgreSQL;
6. prepara diretórios do Laravel;
7. gera caches de configuração, rotas e views;
8. executa migrations por padrão, salvo `RUN_MIGRATIONS=false`;
9. inicia o Apache.

O Render está descrito com health check em `/health/ready`. Antes de publicar, confira variáveis, backup, conexão PostgreSQL, `APP_DEBUG=false`, persistência de imagens, fila, cache, sessão e smoke tests.

Leia [`docs/11-build-e-deploy.md`](docs/11-build-e-deploy.md) e [`docs/deploy-render.md`](docs/deploy-render.md).

---

## Limitações conhecidas

- O estado do projeto Supabase não pode ser confirmado apenas pelo código local.
- Plano, limites, backups, PITR, Storage, Realtime e policies remotas precisam ser conferidos no painel Supabase.
- O disco local do plano gratuito do Render é efêmero.
- O funcionamento real do Spotify depende de credenciais e autorização do aplicativo.
- Providers externos podem sofrer indisponibilidade, rate limit ou mudança de formato.
- MusicBrainz exige User-Agent identificável e respeito aos limites.
- O banco SQLite local não representa automaticamente o banco de produção.
- A imagem Docker precisa ser validada em ambiente com daemon Docker disponível.

---

## Documentação complementar

- [Índice da documentação técnica](docs/README.md)
- [Visão geral](docs/01-visao-geral.md)
- [Arquitetura](docs/02-arquitetura.md)
- [Estrutura do projeto](docs/03-estrutura-do-projeto.md)
- [Funcionalidades](docs/04-funcionalidades.md)
- [Banco de dados](docs/05-banco-de-dados.md)
- [Supabase](docs/06-supabase.md)
- [Autenticação e segurança](docs/07-autenticacao-e-seguranca.md)
- [APIs e integrações](docs/08-apis-e-integracoes.md)
- [Variáveis de ambiente](docs/09-variaveis-de-ambiente.md)
- [Desenvolvimento local](docs/10-desenvolvimento-local.md)
- [Build e deploy](docs/11-build-e-deploy.md)
- [Manutenção](docs/12-manutencao.md)
- [Testes e validação](docs/13-testes-e-validacao.md)
- [Solução de problemas](docs/14-solucao-de-problemas.md)
- [Backup e recuperação](docs/15-backup-e-recuperacao.md)
- [Contribuição](docs/16-contribuicao.md)
- [Glossário](docs/17-glossario.md)
- [Histórico técnico](docs/18-historico-tecnico.md)
- [Auditoria das APIs musicais](docs/api-audit.md)
- [Deploy no Render](docs/deploy-render.md)

---

## Contribuição

Antes de alterar o projeto:

1. leia a documentação relacionada ao escopo;
2. preserve migrations e dados existentes;
3. adicione ou ajuste testes;
4. rode a suíte PHP e o build frontend;
5. revise o diff para não incluir segredos;
6. documente riscos, rollback e impacto operacional.

Consulte [`docs/16-contribuicao.md`](docs/16-contribuicao.md).

---

## Licença e autoria

Consulte os arquivos legais e a configuração do repositório para a licença aplicável. A autoria e a sequência oficial de alterações devem ser verificadas no histórico Git.
