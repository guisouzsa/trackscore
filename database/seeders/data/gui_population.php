<?php

/**
 * População de DEMONSTRAÇÃO do perfil "gui" (complementa gui_demo_reviews.php).
 * Todos os ids são do Deezer e foram conferidos na API em 03/12/2026 (discografias dos artistas);
 * o seeder importa pelo catálogo e confere o artista antes de gravar. As opiniões são da conta de demonstração.
 *
 * reviews:  [deezer_album_id, artista esperado, nota, comentário|null, status da biblioteca (opcional, padrão 'listened')]
 */
return [
    'profile' => [
        'display_name' => 'Gui',
        'bio' => 'Indie, pop e k-pop em rotação. Guardo aqui o que ouvi e o que achei, sem medo de dar nota baixa.',
    ],

    'reviews' => [
        // aespa
        [653112011, 'aespa', 4.5, 'Primeiro álbum cheio e dá pra sentir a ambição. Armageddon e Supernova abrem o disco já em alto volume.'],
        [508147221, 'aespa', 4.0, 'Drama tem um som mais cheio do que os EPs anteriores e eu volto nele com frequência.'],
        [651837021, 'aespa', 4.5, 'Whiplash é aquele tipo de faixa-título que gruda no primeiro minuto. O EP todo mantém o nível.'],
        [261847142, 'aespa', 3.5, null],
        [435407887, 'aespa', 3.5, 'Tem mais ideia do que acabamento, mas Spicy ainda funciona muito bem.'],
        [328586877, 'aespa', 3.0, null],
        [811716141, 'aespa', 3.5, null],
        [988358851, 'aespa', 3.0, 'Esperava mais de um segundo álbum. Tem boas faixas, mas some no meio.'],
        // ANAVITÓRIA
        [69457322, 'ANAVITÓRIA', 4.0, 'As duas vozes juntas são o melhor argumento do álbum. Leve sem ficar bobo.'],
        [119399852, 'ANAVITÓRIA', 3.5, null],
        [192564652, 'ANAVITÓRIA', 4.0, 'Disco de varanda: bom pra ouvir sem pressa e sem fazer mais nada.'],
        [681681221, 'ANAVITÓRIA', 4.5, 'O mais maduro da dupla, na minha opinião. As letras ficaram mais diretas.'],
        [820724881, 'ANAVITÓRIA', 4.0, null],
        [213539402, 'ANAVITÓRIA', 3.5, null],
        // Jão
        [70550092, 'Jão', 4.0, 'Foi o disco que me fez prestar atenção nele. Cru, mas já com a assinatura de refrão grande.'],
        [113776342, 'Jão', 4.5, 'ANTI-HERÓI tem um clima de fim de festa que eu adoro. Quase não pulo faixa.'],
        [264979362, 'Jão', 4.0, null],
        [474461765, 'Jão', 3.5, 'Produção impecável, mas menos arriscado do que os anteriores.'],
        [598315132, 'Jão', 3.0, null],
        [1035598992, 'Jão', 4.5, 'Mais íntimo e mais estranho, no bom sentido. Entrou direto pra rotação do mês.'],
        // ATEEZ
        [160686872, 'ATEEZ', 4.0, 'A energia do grupo aparece inteira aqui. Não tem muita pausa, e tudo bem.'],
        [257301572, 'ATEEZ', 3.5, null],
        [340159377, 'ATEEZ', 3.5, null],
        [513285991, 'ATEEZ', 4.5, 'Fecha a fase com força. Gosto de como a sequência de faixas conta uma história.'],
        [589879122, 'ATEEZ', 4.0, null],
        [665919931, 'ATEEZ', 3.5, 'Bom, mas a primeira parte me pegou mais.'],
        // BTS
        [274139902, 'BTS', 4.5, 'Wings é longo e irregular, mas as faixas solo mostram cada um dos sete. Blood Sweat & Tears merece o hype.'],
        [277545592, 'BTS', 4.0, null],
        [278473182, 'BTS', 3.5, 'Cheio de faixas boas, só acho que perde um pouco de unidade.'],
        [274139972, 'BTS', 4.0, 'Disco de pandemia que soa honesto. Life Goes On abraça.'],
        [325690137, 'BTS', 3.0, null],
        [277545702, 'BTS', 3.5, null],
        // Harry Styles
        [41373501, 'Harry Styles', 3.5, 'Estreia com cara de pastiche de rock clássico. Sign of the Times segura tudo.'],
        [122664252, 'Harry Styles', 4.5, 'Fine Line tem aquela mistura de leve e melancólico que eu procuro. Cherry e Falling são difíceis de superar.'],
        [319924157, 'Harry Styles', 4.0, null],
        [932772571, 'Harry Styles', 3.0, 'Ainda estou decidindo. Tem ideia boa, mas não grudou como os anteriores.'],
        // Lana Del Rey
        [1503218, 'Lana Del Rey', 4.0, null],
        [7898271, 'Lana Del Rey', 4.5, 'Ultraviolence é escuro e arrastado do jeito certo. Ouço de madrugada.'],
        [11196730, 'Lana Del Rey', 3.5, null],
        [44696911, 'Lana Del Rey', 3.0, 'Comprido demais. Metade das faixas segura, a outra metade só passa.'],
        [108706862, 'Lana Del Rey', 5.0, 'Pra mim é o melhor dela. Venice Bitch ganha a faixa de dez minutos e não cansa.'],
        [215960112, 'Lana Del Rey', 4.0, null],
        [267169752, 'Lana Del Rey', 3.5, null],
        [420368197, 'Lana Del Rey', 4.5, 'Estranho, falado, cheio de pausa. Gosto muito de como A&W vira outra música no meio.'],
        // JENNIE
        [722792241, 'JENNIE', 3.5, 'Primeiro disco cheio com ideias boas e algumas faixas que passam batido.'],
        [520798262, 'JENNIE', 3.0, null],
        // TWICE
        [210379642, 'TWICE', 4.0, null],
        [210380532, 'TWICE', 4.0, 'What is Love? tem refrão perfeito pra ouvir no ônibus.'],
        [210379072, 'TWICE', 3.5, null],
        [210483582, 'TWICE', 3.5, null],
        [72694402, 'TWICE', 3.0, 'Tem hits, mas o conjunto é irregular.'],
        // Stray Kids (opinião editorial da conta: predominantemente negativa)
        [303671207, 'Stray Kids', 2.0, 'Muito barulho e pouca canção. Esperava refrão e recebi só efeito.'],
        [363341477, 'Stray Kids', 1.5, 'Não consegui chegar ao final sem pular faixa. Tudo na mesma intensidade e sem respiro.', 'dropped'],
        [447279595, 'Stray Kids', 2.0, 'Faixas com cara de molde repetido. Não voltei depois da primeira audição.', 'dropped'],
        [292340372, 'Stray Kids', 3.0, 'O mais equilibrado que ouvi deles, e mesmo assim só mediano.'],
        [292341032, 'Stray Kids', 2.0, null],
        [406161467, 'Stray Kids', 1.5, 'Produção pesada demais e melodia de menos. Abandonei no meio.', 'dropped'],
        [510153221, 'Stray Kids', 2.5, null],
        [292340262, 'Stray Kids', 2.5, 'Tem momentos, mas nenhum que me faça querer repetir.'],
        [292339962, 'Stray Kids', 1.5, null],
        // Laufey
        [353384337, 'Laufey', 4.5, 'Delicado e bem escrito. Valentine é o tipo de música que eu mando pra todo mundo.'],
        [448448585, 'Laufey', 4.5, 'Uma Bewitched pra ouvir com chá e chuva. Os arranjos de cordas fazem diferença.'],
        [403589897, 'Laufey', 4.0, null, 'listened'],
        [806692801, 'Laufey', 4.0, null],
        [360142137, 'Laufey', 3.5, null],
        // Urias
        [447132785, 'Urias', 4.5, 'HER MIND mostra a Urias no seu melhor: voz, atitude e produção ousada.'],
        [459554885, 'Urias', 4.0, 'FÚRIA vai direto ao ponto. Diaba continua sendo difícil de tirar da cabeça.'],
        [801327431, 'Urias', 4.0, null],
        [459549245, 'Urias', 3.5, null],
    ],

    /** Avaliações de faixas: [deezer_track_id, artista esperado, nota, comentário|null] */
    'track_reviews' => [
        [1031382712, 'Taylor Swift', 5.0, 'cardigan é a faixa em que ela mais soa à vontade. Perfeita do começo ao fim.'],
        [1031382772, 'Taylor Swift', 4.5, null],
        [918599442, 'Phoebe Bridgers', 4.5, 'Kyoto tem energia de sobra e um refrão que não pede licença.'],
        [918599522, 'Phoebe Bridgers', 5.0, 'O final de Punisher merece o grito. Sempre arrepia.'],
        [739421462, 'Lana Del Rey', 5.0, 'Venice Bitch sozinha já justifica o álbum.'],
        [2202736517, 'Lana Del Rey', 4.5, null],
        [1756569577, 'Harry Styles', 4.0, 'Late Night Talking é leve do jeito que eu gosto.'],
        [1899598007, 'Laufey', 4.5, null],
        [3030102541, 'aespa', 4.5, 'Whiplash gruda no primeiro refrão e não larga.'],
        [3264436181, 'JENNIE', 3.5, null],
        [3293325621, 'Tim Bernardes', 4.5, 'Recomeçar resume o disco inteiro em poucos minutos.'],
        [1560787082, 'BTS', 4.5, null],
        [2303246835, 'Stray Kids', 2.0, 'S-Class tem muita produção e pouca música por baixo dela.'],
        [1688659997, 'Stray Kids', 2.0, null],
    ],

    /** Álbuns favoritos (deezer album id). Destaques só são aplicados em vagas livres, na ordem. */
    'favorite_albums' => [
        162683632, 139385112, 721782521, 732338471, 108706862, 420368197, 353384337, 122664252, 272247412,
        46673272, 113776342, 447132785, 720732981, 348365347,
    ],
    'highlights' => [162683632, 139385112, 721782521],

    /** Artistas favoritos: [nome, deezer_artist_id|null (null = já existe no catálogo, busca pelo nome)] */
    'favorite_artists' => [
        ['Taylor Swift', null], ['Phoebe Bridgers', null], ['Tim Bernardes', null], ['Lizzy McAlpine', null],
        ['aespa', 113547672], ['ANAVITÓRIA', 7765128], ['Jão', 5297266], ['ATEEZ', 49280302], ['BTS', 6982223],
        ['Harry Styles', 5313805], ['Lana Del Rey', 1424821], ['JENNIE', 1228100], ['TWICE', 161553],
        ['Laufey', 12369444], ['Urias', 7892860],
    ],

    /** Faixas favoritas (deezer track id; as mesmas das avaliações positivas). */
    'favorite_tracks' => [1031382712, 1031382772, 918599442, 918599522, 739421462, 2202736517, 1899598007, 3293325621, 1756569577, 3030102541, 3264436181, 1560787082],

    /** Biblioteca de álbuns SEM avaliação: [deezer_album_id, status] */
    'library_extra' => [
        [210092302, 'want'], [117722632, 'want'], [504842441, 'want'], [336672317, 'want'], [1027708382, 'want'], [1063691591, 'want'],
        [953309981, 'listening'], [647611281, 'listening'], [459549265, 'listening'], [64574952, 'listening'], [210486222, 'listening'],
        [292339972, 'dropped'], [292340502, 'dropped'], [292340142, 'dropped'],
    ],

    /** Listas: slug => [título, descrição, pública?, [deezer album ids na ordem]] */
    'lists' => [
        'albuns-que-moram-na-minha-cabeca' => ['Álbuns que moram na minha cabeça', 'Os discos que eu volto a ouvir sem decidir: eles simplesmente aparecem de novo.', true, [162683632, 139385112, 721782521, 122664252, 108706862, 353384337, 113776342]],
        'meus-favoritos-de-todos-os-tempos' => ['Meus favoritos de todos os tempos', 'Se eu tivesse que levar poucos álbuns, seriam esses. A ordem muda conforme o humor.', true, [162683632, 139385112, 721782521, 272247412, 108706862, 122664252, 732338471, 720732981]],
        'para-ouvir-em-dias-nublados' => ['Para ouvir em dias nublados', 'Cordas, voz baixa e pouca pressa. Combina com chuva na janela.', true, [192580112, 46673272, 420368197, 215960112, 448448585, 564908702, 7898271]],
        'indie-e-folk-para-sentir-tudo' => ['Indie e folk para sentir tudo', 'Letras que doem um pouco e arranjos que acolhem. Preparar o lenço.', true, [139385112, 46673272, 348365347, 564908702, 162683632, 192580112, 721782521]],
        'pop-que-nao-sai-da-cabeca' => ['Pop que não sai da cabeça', 'Refrão grudento, produção afiada e zero culpa.', true, [504180521, 122664252, 319924157, 108447472, 368474187, 508147221, 651837021]],
        'k-pop-que-vale-a-pena-revisitar' => ['K-pop que vale a pena revisitar', 'Discos do gênero que envelheceram bem na minha estante.', true, [653112011, 508147221, 651837021, 278473182, 274139902, 277545592, 160686872, 513285991, 722792241]],
        'albuns-que-me-surpreenderam' => ['Álbuns que me surpreenderam', 'Entrei sem muita expectativa e saí querendo ouvir de novo.', true, [681681221, 1035598992, 447132785, 806692801, 820724881, 598315132]],
        'nem-tudo-e-perfeito' => ['Nem tudo é perfeito', 'Lançamentos que não me ganharam. Opinião pessoal, sujeita a revisão.', false, [829966251, 1103662682, 1148844011, 303671207, 363341477, 447279595, 574109801]],
        'descobertas-musicais' => ['Descobertas musicais', 'Artistas que entraram na minha rotação mais recentemente.', true, [448448585, 459554885, 192564652, 264979362, 732338471, 801327431]],
        'minha-selecao-brasileira' => ['Minha seleção brasileira', 'Música brasileira que eu defendo em qualquer conversa.', true, [721782521, 732338471, 720732981, 431239617, 459554885, 192564652, 119399852, 113776342, 474461765]],
        'para-ouvir-depois' => ['Para ouvir depois', 'Fila de espera. Só entra aqui o que eu ainda não ouvi com atenção.', false, [210092302, 117722632, 504842441, 336672317, 1027708382]],
    ],
];
