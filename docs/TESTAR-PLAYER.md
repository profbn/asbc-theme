# Diagnóstico de vídeo da TV ASBC

## 1. Configuração no WordPress

Após atualizar o tema, vá a **Aparência > Transmissão ASBC** e informe os endereços **públicos** HLS:

- **Principal**: `https://cdn.exemplo.com/live/asbc/master.m3u8`
- **Reserva**: URL HLS diferente da principal (opcional)

Salve. Abra a página inicial em janela anônima para evitar cache antigo. O tema mantém os URLs legados como valores iniciais até que sejam alterados.

**Atenção:** o valor `http://127.0.0.1:8092/...` é acessível apenas no próprio servidor, não no computador do visitante. Para usar BNTV Play, configure Nginx/HTTPS de forma que o caminho HLS fique público e acessível no navegador. Exemplo **ilustrativo**, não pressupõe que o seu domínio esteja configurado: `https://cdn.seudominio.com.br/live/asbc/master.m3u8`.

Se existir código de plugin que aplica o filtro `asbc_stream_sources`, ele poderá substituir as URLs configuradas no painel.

## 2. Teste o sinal no servidor

Execute no Linux (substitua pela URL pública de reprodução real; não use chave RTMP):

```bash
getent ahosts asbc.bntv.com.br
curl --location --max-time 15 -i 'https://asbc.bntv.com.br/8d385a50-c5f0-4ddd-8f33-e35e1febbece.m3u8'
```

Respostas possíveis:

- `Could not resolve host`: DNS inválido ou domínio indisponível naquele ambiente.
- `HTTP 404`: caminho da playlist não existe.
- `HTTP 403`: acesso negado pelo servidor/CDN.
- `HTTP 200` com `#EXTM3U`: playlist recuperada (ainda é preciso testar os segmentos).
- `HTTP 200` com HTML em vez de `#EXTM3U`: redirecionamento ou proxy incorreto.

Também é necessário que **todos os segmentos e playlists-filhas** abram, não apenas a playlist mestre.

## 3. Teste no navegador

No navegador, abra F12 > Rede (Network), marque "Disable cache" se disponível, atualize a página e filtre por `m3u8`, `ts` e `m4s`.

- Falha de DNS / `ERR_NAME_NOT_RESOLVED`: revise DNS público do domínio.
- `404`, `403`, `500` ou `502`: revise o servidor e o caminho HLS.
- Erro de **CORS**: o servidor de origem/CDN precisa aceitar a origem do WordPress nas requisições GET e nos segmentos. Normalmente use `Access-Control-Allow-Origin` com a origem do site ou `*` somente para conteúdo realmente público sem cookies/credenciais.
- **Mixed Content**: o WordPress usa HTTPS, mas a playlist foi configurada com HTTP. Publique a playlist também por HTTPS.
- `NotSupportedError` ou `MEDIA_ERR_DECODE`: confira os codecs (ex.: H.264/AAC para compatibilidade ampla).
- Nenhum pedido ao HLS: verifique se `hls.js` e `assets/js/live-player.js` carregaram e não foram bloqueados.

Não coloque senha privada, tokens de ingestão ou credenciais do OBS em uma URL de reprodução pública.

## 4. Revisão da configuração do WordPress

Se a troca de URLs não aparecer na página, limpe o cache do WordPress, proxy reverso e navegador. Verifique se o tema ativo é **ASBC Theme** e se a página inicial é processada pelo arquivo `front-page.php`.

## 5. O que a correção resolve (e o que não resolve)

- Configuração de URLs HLS diretamente pelo administrador.
- Mensagens mais específicas do player.
- Tentativa de conexão à reserva após erros fatais ou ausência prolongada de dados.
- Tratamento de restrição de autoplay.

A correção **não cria sinal de vídeo** nem corrige automaticamente DNS, CORS, codec, certificado TLS, arquivo de playlist ausente ou HLS não publicado pelo servidor. Esses problemas precisam ser resolvidos na origem/CDN.
