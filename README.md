# ASBC Theme — Tema WordPress

Tema clássico do WordPress para o site TV ASBC, com transmissão ao vivo, publicações e jogo da cobrinha.

## Requisitos

- WordPress atualizado e PHP 8.0 ou superior (recomendado).
- Conexão com a internet para carregar a biblioteca HLS.js via CDN.
- Servidor HLS com playlist M3U8 ativa e permissões CORS adequadas para o domínio do site.

## Instalação

1. **Faça backup** do diretório do tema em produção e do banco de dados.
2. Baixe o código do tema e coloque a pasta `asbc-theme` em `wp-content/themes/`.
3. Em **Aparência > Temas**, ative **ASBC Theme**.
4. Em **Aparência > Menus**, configure **Menu Principal** e, se quiser, **Menu Rodapé**.
5. Em **Aparência > Personalizar > Identidade do site**, selecione a logo da emissora.
6. Em **Configurações > Geral**, configure o fuso horário do site.
7. Valide a página inicial, os posts, categorias, busca, menu móvel e transmissão principal/reserva.

## Transmissão ao vivo

A página inicial usa `front-page.php` e `assets/js/live-player.js`. Os endereços principal e reserva podem ser configurados no painel **Aparência > Transmissão ASBC**, sem editar PHP. Os URLs antigos são somente valores iniciais. O player tenta a reserva em falhas fatais e dispõe do botão **Tentar novamente**.

### Testar o HLS antes de colocar no ar

1. Entre no WordPress como administrador e abra **Aparência > Transmissão ASBC**.
2. Cole o endereço **principal** (e, opcionalmente, o **reserva**) na área de edição.
3. Selecione **Principal** ou **Reserva** e clique em **Testar HLS**. Observe o vídeo e o status; o teste é **privado, no navegador do administrador** e não altera o link visto pelo público.
4. Se ainda não quiser publicar, clique em **Salvar rascunho**. O endereço ativo continuará o mesmo após salvar.
5. Quando conferir imagem/áudio, clique em **Publicar transmissão** e confirme. **Só essa operação altera os links publicados pelo tema.**
6. Abra a página inicial em uma janela anônima para validar o resultado e limpe eventuais caches.

**Importante:** a prévia confirma reprodução naquele navegador e naquele momento; não certifica estabilidade contínua. Para HLS, é necessário que playlists, segmentos, TLS/HTTPS, CORS e codecs estejam corretos. **O tema não recebe RTMP, RTSP ou SRT diretamente**: configure uma URL HLS pública fornecida pela infraestrutura de streaming. Consulte [o diagnóstico de vídeo](docs/TESTAR-PLAYER.md).

Opcionalmente, um plugin personalizado também pode substituir os endereços por meio do filtro `asbc_stream_sources`:

```php
add_filter( 'asbc_stream_sources', function ( $streams ) {
    $streams['primary'] = 'https://exemplo.com/live.m3u8';
    $streams['backup']  = 'https://exemplo.com/backup.m3u8';
    return $streams;
} );
```

O filtro deve receber endereços HTTPS válidos. **Os arquivos M3U8 e a política CORS pertencem ao servidor de streaming**; o tema não pode corrigir erros de origem ou indisponibilidade desse servidor.

## Recursos

- Tema claro e escuro, com escolha guardada no navegador.
- Menu responsivo com navegação por teclado e botões de submenu.
- Identidade visual editável por logo personalizada, preservando o logo de fallback.
- Cartões de notícias, arquivos e pesquisa responsivos.
- Jogo da cobrinha como modelo de página.

## Verificação após atualização

- Teste com um navegador no computador e outro no celular.
- Verifique o modo claro/escuro e a persistência após atualizar a página.
- Confirme o funcionamento de menus e submenus por clique e tecla Tab.
- Simule falha do HLS principal para verificar a troca para o reserva.
- Confira em **Ferramentas > Saúde do site** se há novos avisos.
- Mantenha um tema padrão instalado para permitir recuperação em caso de erro.

## Código

CSS em `assets/css/main.css`; JavaScript em `assets/js/`. Os assets são carregados por `wp_enqueue_scripts` em `functions.php`, seguindo as práticas do WordPress.

Referências: [Documentação de temas WordPress](https://developer.wordpress.org/themes/) e [hls.js](https://github.com/video-dev/hls.js).
