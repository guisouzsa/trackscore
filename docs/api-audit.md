# Auditoria das APIs musicais

Gerada em 2026-12-02. Os resultados abaixo vêm de requisições reais feitas por `php artisan catalog:audit`
(reexecute o comando para atualizar). Nada aqui foi simulado. Onde não foi possível testar, está escrito.

## Resultado dos testes reais

| Fonte | Situação no teste | Observação |
|---|---|---|
| Deezer (busca, detalhe de álbum, artista, charts) | **OK (HTTP 200, ~0,5–0,7 s)** | Sem chave. Devolve capa em alta, UPC, gravadora, nº de faixas, ISRC por faixa. |
| iTunes Search | **OK (HTTP 200)** | Sem chave. Limite documentado ≈ 20 req/min por IP; o app usa 14/min. Só fallback. |
| MusicBrainz | **FALHOU: HTTP 503 em todas as tentativas do dia** | A resposta foi "servidor ocupado", do lado deles. Não deu para validar o formato nesta data. O código tem fallback e circuit breaker; o enriquecimento (gêneros por release-group) fica inativo enquanto estiver fora. |
| Cover Art Archive | **NÃO TESTADO** | Depende de um id do MusicBrainz, que não respondeu. Um teste anterior com id chutado deu 404 e foi descartado por não valer como evidência. |
| ListenBrainz (stats públicas) | OK (HTTP 200) | Testada só a disponibilidade; **não está integrada** ao app. |
| Wikidata (busca) | OK (HTTP 200) | Disponível; **não está integrada**. |
| Wikipedia pt (resumo) | **OK (HTTP 200)** | Usada para a biografia do artista, com atribuição CC BY-SA e filtro contra homônimos. |
| Spotify Web API | **NÃO TESTADO** | Sem credenciais neste ambiente. Código integrado (busca, OAuth, top itens), mas nunca exercitado contra a API real. |
| Last.fm | NÃO TESTADO / não integrada | Exige API key. |
| Discogs | NÃO TESTADO / não integrada | Exige token para busca. |

## Decisões

- **Fonte principal: Deezer.** É a única testada com dados completos e sem credencial.
- **Reserva: iTunes e MusicBrainz**, usados só quando a principal falha ou devolve pouco.
- **Spotify é opcional.** Em modo de desenvolvimento a API restringe a poucos usuários cadastrados à mão, então não pode ser dependência.
- Cada fonte tem timeout, limite local de requisições por minuto, circuit breaker (3 falhas em 5 min pausam a fonte por 120 s) e cache (`config/music.php`).
- Capas ausentes aparecem como placeholder; o app nunca inventa imagem nem nota.

## Limitações conhecidas

- As prévias de áudio e as URLs de capa do Deezer vêm de CDN deles e podem expirar.
- Álbuns importados do iTunes costumam vir sem faixas e sem UPC.
- Sem GD instalado no PHP local, o redimensionamento de avatar não é feito; o upload é limitado a 2 MB.
