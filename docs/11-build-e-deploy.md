# 11. Build e deploy

Última atualização: 2026-12-03.

```bash
composer install --no-interaction
npm install
npm run build
php artisan test
```

O `Dockerfile` faz etapa Node para assets e runtime PHP 8.2 com Apache, extensões PostgreSQL e document root em `public`. `docker/entrypoint.sh` prepara diretórios, caches Laravel e executa `php artisan migrate --force` por padrão; `RUN_MIGRATIONS=false` desabilita.

`render.yaml` descreve serviço web gratuito, health check `/health/ready` e `autoDeploy: false`. O procedimento detalhado está em [`deploy-render.md`](deploy-render.md).

Antes de publicar: confira segredos, APP_DEBUG, APP_KEY, banco SSL, migrations, backup, assets, sessão, fila, storage e smoke tests. O daemon Docker local não estava disponível na auditoria registrada; a imagem não foi construída nessa validação.
