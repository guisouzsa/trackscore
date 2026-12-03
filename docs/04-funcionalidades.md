# 4. Funcionalidades

Última atualização: 2026-12-03.

## Catálogo e descoberta

Busca e páginas de álbum, faixa e artista usam controllers de catálogo/busca/descoberta e `app/Services/Music`. Deezer é a fonte prioritária; iTunes e MusicBrainz atuam como reserva. Biografias podem vir da Wikipedia.

## Conta e perfil

Há login, cadastro, recuperação de senha, configurações, username, avatar e banner. O perfil público usa `/@{user}` e abas de atividade, avaliações, biblioteca, listas e conexões. `/u/{path}` permanece como redirecionamento legado.

## Avaliações e biblioteca

Usuários avaliam álbuns e faixas em escala de 0 a 5, com incrementos de 0,5. Biblioteca, favoritos e destaque de favorito são persistidos. Avaliações antigas podem conservar o valor legado conforme as migrations.

## Social, colagens e cartões

Seguidores, curtidas, comentários, notificações e listas públicas usam rotas autenticadas e policies. Colagens guardam referências de álbuns e configuração visual; cartões de avaliação podem salvar preferências. Avatar/banner usam `user_images`.

## Spotify e estatísticas

Spotify é opcional. O código contém conexão, callback, refresh, sincronização e visualização de estatísticas; o uso depende de credenciais e disponibilidade da API. A auditoria local não validou chamadas Spotify reais.
