(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const video = document.getElementById('asbc-preview-video');
        const start = document.getElementById('asbc-preview-start');
        const stop = document.getElementById('asbc-preview-stop');
        const status = document.getElementById('asbc-preview-status');
        const sourceChoice = document.getElementById('asbc-preview-source');
        const primaryField = document.getElementById('asbc_stream_primary');
        const backupField = document.getElementById('asbc_stream_backup');
        const form = document.getElementById('asbc-stream-form');
        const publishButton = document.getElementById('asbc-publish-stream');

        if (!video || !start || !stop || !status || !sourceChoice || !primaryField || !backupField) {
            return;
        }

        let hls = null;
        let timeout = null;
        let session = 0;
        let currentUrl = '';
        let lastWorkingUrl = '';

        function tell(message) {
            status.textContent = message;
        }

        function clearTimeoutHandle() {
            if (timeout !== null) {
                window.clearTimeout(timeout);
                timeout = null;
            }
        }

        function clearPreview() {
            session++;
            clearTimeoutHandle();
            if (hls) {
                hls.destroy();
                hls = null;
            }
            video.pause();
            video.removeAttribute('src');
            video.load();
            currentUrl = '';
        }

        function fail(message, id) {
            if (id !== session) return;
            clearTimeoutHandle();
            tell('Falha no teste: ' + message + '. Verifique HTTPS, CORS, endereço e segmentos HLS.');
        }

        function tryPlay(id) {
            if (id !== session) return;
            let promise;
            try {
                promise = video.play();
            } catch (_error) {
                fail('O navegador não conseguiu iniciar a reprodução', id);
                return;
            }
            if (promise && typeof promise.catch === 'function') {
                promise.catch(function (error) {
                    if (id !== session || (error && error.name === 'AbortError')) return;
                    if (error && error.name === 'NotAllowedError') {
                        clearTimeoutHandle();
                        tell('O navegador bloqueou a reprodução automática. Clique em Reproduzir no vídeo.');
                        return;
                    }
                    fail('Erro de reprodução ou codec incompatível', id);
                });
            }
        }

        function test() {
            const url = (sourceChoice.value === 'backup' ? backupField.value : primaryField.value).trim();
            clearPreview();

            if (!/^https?:\/\/\S+$/i.test(url)) {
                tell('Informe uma URL HTTP/HTTPS de playlist HLS válida antes de testar.');
                return;
            }

            if (window.location.protocol === 'https:' && /^http:\/\//i.test(url)) {
                tell('A página do WordPress usa HTTPS. Esta URL HTTP pode ser bloqueada pelo navegador (conteúdo misto).');
                return;
            }

            const id = session;
            currentUrl = url;
            tell('Carregando o HLS para teste privado...');

            timeout = window.setTimeout(function () {
                if (id === session) {
                    fail('não houve reprodução em 25 segundos', id);
                }
            }, 25000);

            if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = url;
                video.load();
                // Safari reproduz HLS nativamente; o estado "playing" valida a prévia.
                tryPlay(id);
                return;
            }

            if (typeof Hls === 'undefined' || !Hls.isSupported()) {
                fail('o navegador não suporta HLS e a biblioteca hls.js não carregou', id);
                return;
            }

            try {
                const player = new Hls({ enableWorker: true });
                hls = player;

                player.on(Hls.Events.MEDIA_ATTACHED, function () {
                    if (id === session) player.loadSource(url);
                });

                player.on(Hls.Events.MANIFEST_PARSED, function () {
                    if (id !== session) return;
                    tell('Playlist carregada. Aguardando os primeiros quadros do vídeo...');
                    tryPlay(id);
                });

                player.on(Hls.Events.ERROR, function (_event, data) {
                    if (id !== session || !data || !data.fatal) return;
                    const httpCode = data.response && data.response.code;
                    const reason = httpCode
                        ? 'servidor respondeu HTTP ' + httpCode
                        : (data.type === 'networkError'
                            ? 'erro de rede, DNS ou CORS'
                            : 'erro de mídia ou formato do sinal');
                    fail(reason, id);
                });
                player.attachMedia(video);
            } catch (_error) {
                fail('falha ao inicializar o player de teste', id);
            }
        }

        video.addEventListener('playing', function () {
            if (!currentUrl) return;
            clearTimeoutHandle();
            lastWorkingUrl = currentUrl;
            tell('Reprodução confirmada neste navegador. Confira imagem e áudio antes de publicar.');
        });

        video.addEventListener('error', function () {
            if (currentUrl && video.canPlayType('application/vnd.apple.mpegurl')) {
                fail('o navegador não conseguiu carregar o sinal HLS', session);
            }
        });

        start.addEventListener('click', test);

        stop.addEventListener('click', function () {
            clearPreview();
            tell('Teste interrompido. Nenhuma alteração foi feita na transmissão pública.');
        });

        if (form && publishButton) {
            form.addEventListener('submit', function (event) {
                // Não pedir confirmação ao salvar rascunho.
                const submitter = event.submitter || null;
                if (submitter !== publishButton) return;

                const url = primaryField.value.trim();
                if (!url) return; // A validação PHP mostra o erro.
                const message = lastWorkingUrl === url
                    ? 'Publicar este link HLS na página inicial para todos os visitantes?'
                    : 'O link principal NÃO teve reprodução confirmada nesta prévia. Deseja publicar mesmo assim?';

                if (!window.confirm(message)) {
                    event.preventDefault();
                } else {
                    clearPreview();
                }
            });
        }

        window.addEventListener('pagehide', clearPreview);
    });
}());
