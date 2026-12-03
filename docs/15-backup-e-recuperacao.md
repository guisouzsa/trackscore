# 15. Backup e recuperação

Última atualização: 2026-12-03.

Proteja banco, procedimento de configuração sem segredos, imagens/uploads fora do banco, migrations e versão do código. Para SQLite, pare escritores, copie `database/database.sqlite` e valide a cópia.

No Supabase, confirme backup automático, retenção e PITR disponíveis no plano. Faça export lógico antes de mudanças e teste restauração em banco separado; o checkout não comprova a política remota.

Recuperação: identificar ponto e versão, restaurar isoladamente, validar migrations/integridade/login, revisar variáveis e rotação de credenciais, então liberar tráfego após smoke test. `trackscore:copy-data` é ferramenta de cópia, não backup.
