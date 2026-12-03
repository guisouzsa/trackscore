# 10. Desenvolvimento local

Última atualização: 2026-12-03.

Requisitos: PHP 8.2+, Composer, Node/npm e extensões compatíveis. Para SQLite, habilite SQLite/PDO SQLite.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm.cmd run build
php artisan serve
```

`composer run dev` inicia os processos definidos no Composer. `GuiDemoSeeder` e `GuiPopulationSeeder` são para local/teste; o demo pode consultar fontes reais e criar dados. Não execute em produção sem entender o impacto.

Para diagnosticar, registre `php -v`, `composer check-platform-reqs`, `php artisan migrate:status`, `php artisan about` e os testes. Não apague banco/storage sem backup e sem confirmar o alvo.
