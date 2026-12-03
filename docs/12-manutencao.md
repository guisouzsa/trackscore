# 12. Manutenção

Última atualização: 2026-12-03.

Acompanhe saúde, erros, latência, logs por `request_id`, espaço, conexões, crescimento do banco, dependências e fontes externas. Rode testes e build antes de mudanças.

Após alteração de configuração em produção, recrie caches apropriados. Não combine rollback de código com rollback destrutivo de banco sem plano. Migrations devem ser aditivas quando possível.

Providers externos podem mudar limites ou formatos. `catalog:audit` detecta regressões, mas faz chamadas reais e não substitui testes simulados. MusicBrainz exige User-Agent identificável.

Se `QUEUE_CONNECTION=database`, execute worker e monitore `failed_jobs`. O agendamento de `notifications:prune` precisa de scheduler ativo.
