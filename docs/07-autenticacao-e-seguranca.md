# 7. Autenticação e segurança

Última atualização: 2026-12-03.

O Laravel gerencia sessão, login, cadastro e recuperação de senha. Rotas de mutação ficam protegidas por `auth` quando necessário. Policies protegem reviews, faixas, comentários e listas.

Proteções observadas: CSRF e validação Laravel; rate limit para login, cadastro, notificações, ações sociais, busca e providers; tokens Spotify criptografados e ocultos no modelo; proxy de capas com allowlist, HTTPS, tipo de imagem e limite; request ID; RLS condicional no PostgreSQL.

Não versione `.env`, chaves, senhas, APP_KEY, dumps ou tokens. Em produção use `APP_DEBUG=false`, HTTPS, domínio correto, cookies seguros e segredo de banco restrito. `trustProxies('*')` assume proxy confiável na frente do app; confirme essa topologia.

O Render gratuito tem disco efêmero. `user_images` cobre avatar/banner atuais, mas não prova que todo arquivo histórico esteja persistido de modo durável.
