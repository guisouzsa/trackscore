# 1. Visão geral

Última atualização: 2026-12-03.

O Track Score é uma aplicação Laravel monolítica orientada a servidor. A interface é renderizada principalmente com Blade; Vite compila CSS e JavaScript. O domínio combina catálogo musical externo com dados sociais e pessoais persistidos pelo próprio aplicativo.

## Objetivos funcionais

- descobrir álbuns, faixas e artistas;
- registrar avaliações de álbuns e faixas;
- manter biblioteca, favoritos e listas;
- publicar perfil, atividade, comentários e seguidores;
- montar colagens e cartões compartilháveis;
- exibir estatísticas e retrospectivas;
- conectar opcionalmente uma conta Spotify.

## Limites conhecidos

O repositório não comprova o estado do projeto Supabase, do serviço Render ou das configurações Spotify em produção. Também não há garantia de persistência de arquivos no disco efêmero do plano gratuito do Render.
