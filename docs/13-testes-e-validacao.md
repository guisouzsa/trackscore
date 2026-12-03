# 13. Testes e validação

Última atualização: 2026-12-03.

```bash
php artisan test
php artisan test --testsuite=Feature
php artisan route:list
composer validate --no-check-publish
npm.cmd run build
```

A validação registrada aprovou 100 testes, 579 asserções, build Vite, Composer, sintaxe PHP dos componentes de saúde e rotas health. A contagem pode mudar.

Spotify real, painel Supabase, imagem Docker e deploy Render não foram validados nessa evidência. Faça smoke tests pós-deploy para cobrir esses limites. Antes de publicar, confirme suíte, build, migrations, health, autenticação, escrita/leitura de avaliação e catálogo.
