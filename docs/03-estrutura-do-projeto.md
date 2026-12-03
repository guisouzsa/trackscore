# 3. Estrutura do projeto

Última atualização: 2026-12-03.

```text
app/                 domínio Laravel, controllers, models, policies e services
bootstrap/            inicialização do aplicativo
config/               configuração Laravel e integrações
database/             migrations, seeders e SQLite local
docker/               entrypoint da imagem de produção
docs/                 documentação e auditorias
legacy-php/           código legado preservado
public/               front controller e arquivos públicos
resources/            Blade, CSS e JavaScript fonte
routes/               web e console
storage/              logs, cache, sessões e arquivos locais
tests/                testes Feature e Unit
Dockerfile            build de assets e runtime Apache/PHP
render.yaml           descrição do serviço Render
vite.config.js        pipeline de assets
```

Arquivos `.env`, bancos locais, logs, `vendor/` e `node_modules/` não devem ser versionados. A lista efetiva é controlada pelo `.gitignore`.

## Entradas

- `public/index.php`: entrada HTTP.
- `routes/web.php`: rotas da aplicação.
- `routes/console.php`: comandos e agendamento.
- `artisan`: CLI Laravel.
- `resources/js/app.js`: entrada frontend.
- `vite.config.js`: build de CSS/JS.
