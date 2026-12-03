# Track Score

Plataforma web para registrar, avaliar e organizar experiências musicais. O projeto permite consultar catálogo, avaliar álbuns e faixas, manter biblioteca e favoritos, criar listas e colagens, acompanhar atividade social, visualizar estatísticas e integrar opcionalmente com o Spotify.

## Stack

- Laravel 12 e PHP 8.2+;
- Blade, Vite, Tailwind CSS e JavaScript;
- SQLite para desenvolvimento e PostgreSQL/Supabase como opção de produção;
- Deezer, iTunes, MusicBrainz e Wikipedia como fontes de catálogo/enriquecimento;
- Spotify opcional para conexão e estatísticas do usuário.

## Início rápido

```bash
composer install
copy .env.example .env        # PowerShell; no Unix use cp
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

Para desenvolvimento com processos simultâneos, use `composer run dev`. Configure as integrações em `.env`; nunca versione credenciais.

## Documentação

A documentação técnica consolidada está em [`docs/README.md`](docs/README.md). Os documentos de auditoria existentes são [`docs/api-audit.md`](docs/api-audit.md) e [`docs/deploy-render.md`](docs/deploy-render.md).

## Comandos úteis

```bash
php artisan test
npm.cmd run build       # no PowerShell, caso npm.ps1 esteja bloqueado
php artisan catalog:audit
php artisan route:list
```

`catalog:audit` faz chamadas reais às fontes configuradas; use-o conscientemente em ambientes com rede.

## Estado da validação local

Na última validação registrada: suíte PHP com 100 testes e 579 asserções aprovadas, build Vite aprovado e `composer validate --no-check-publish` aprovado. Esses números são um retrato da execução local, não uma garantia permanente para qualquer checkout futuro.

## Segurança e dados

Credenciais devem ficar em variáveis de ambiente. Tokens do Spotify são armazenados criptografados pelo modelo correspondente. O disco local do Render é efêmero; imagens de perfil/banner são persistidas no banco por `user_images`, enquanto uploads antigos e demais arquivos devem seguir a política documentada.

Consulte [`docs/07-autenticacao-e-seguranca.md`](docs/07-autenticacao-e-seguranca.md), [`docs/15-backup-e-recuperacao.md`](docs/15-backup-e-recuperacao.md) e [`docs/11-build-e-deploy.md`](docs/11-build-e-deploy.md) antes de operar produção.
