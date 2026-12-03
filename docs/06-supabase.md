# 6. Supabase

Última atualização: 2026-12-03.

O projeto pode usar o PostgreSQL do Supabase como banco externo. `.env.example` recomenda Session Pooler, porta 5432 e `DB_SSLMODE=require`; valores reais nunca devem ser documentados.

## Comprovado no código

- há configuração PostgreSQL e SSL;
- `render.yaml` usa variáveis de banco do serviço;
- migration habilita RLS quando o driver é PostgreSQL;
- não há policies RLS declaradas nessa migration;
- o backend usa a conexão Laravel configurada.

## Não verificado

Plano, limites, tamanho, conexões, policies efetivas, backups, PITR, Storage, Realtime, logs e métricas exigem painel Supabase. A ausência de policies no repositório não prova que não existam policies criadas manualmente.

## Risco de RLS

RLS sem policies bloqueia acessos sujeitos a RLS, mas o usuário proprietário usado pelo backend pode contorná-lo. RLS não substitui autenticação, policies Laravel, validação nem separação de credenciais. Confirme qual usuário cada cliente utiliza e mantenha chave de serviço fora do navegador.

## Operação

Faça backup, compare `migrate:status`, aplique migrations controladamente e valide `/health/ready`, login, busca, leitura e escrita. Confira logs e conexões no painel.
