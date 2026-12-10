(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const video = document.getElementById('asbc-player');
        const status = document.getElementById('asbc-player-status');
        const retry = document.getElementById('asbc-player-retry');
        if (!video || !status || !retry) return;

        const sources = [
            { url: (video.dataset.streamPrimary || '').trim(), name: 'principal' },
            { url: (video.dataset.streamBackup || '').trim(), name: 'reserva' }
        ];

        let hls = null;
        let generation = 0;
        let currentSource = null;
        let stallTimer = null;
        let reconnectTimer = null;
        let playbackBlocked = false;
        let failureHandled = false;

        function setStatus(message) {
            status.textContent = message;
        }

        function clearStallTimer() {
            if (stallTimer !== null) {
                window.clearTimeout(stallTimer);
                stallTimer = null;
            }
        }

        function clearReconnectTimer() {
            if (reconnectTimer !== null) {
                window.clearTimeout(reconnectTimer);
                reconnectTimer = null;
            }
        }

        function scheduleReconnect() {
            clearReconnectTimer();
            if (!sources[0].url && !sources[1].url) return;
            reconnectTimer = window.setTimeout(function () {
                if (document.hidden) {
                    scheduleReconnect();
                    return;
                }
                loadSource(sources[0].url ? sources[0] : sources[1]);
            }, 30000);
        }

        function destroyPlayer() {
            clearStallTimer();
            if (hls) {
                hls.destroy();
                hls = null;
            }
            video.pause();
            video.removeAttribute('src');
            video.load();
        }

        function describeHlsError(data) {
            if (!data) return 'Erro inesperado na transmissão';
            const code = data.response && data.response.code;
            if (typeof code === 'number' && code > 0) return 'Servidor respondeu HTTP ' + code;
            if (data.type === 'networkError') {
                return 'Falha de rede, DNS ou CORS ao carregar a transmissão';
            }
            if (data.type === 'mediaError') {
                return 'Falha no formato de áudio ou vídeo';
            }
            return 'Falha na reprodução do sinal';
        }

        function fail(reason, session) {
            if (session !== generation || failureHandled || playbackBlocked) return;
            failureHandled = true;
            clearStallTimer();
            console.warn('[TV ASBC] ' + reason);

            const reserve = sources[1];
            if (currentSource && currentSource.name === 'principal' &&
                    reserve.url && reserve.url !== sources[0].url) {
                setStatus(reason + '. Alternando para o sinal reserva...');
                loadSource(reserve);
                return;
            }

            destroyPlayer();
            setStatus(reason + '. Sinal temporariamente indisponível. Nova tentativa em 30 s ou clique em "Tentar novamente".');
            scheduleReconnect();
        }

        function watchForStall(session) {
            clearStallTimer();
            if (playbackBlocked) return;
            stallTimer = window.setTimeout(function () {
                fail('O vídeo não recebeu dados por 25 segundos', session);
            }, 25000);
        }

        function playVideo(session) {
            if (session !== generation) return;

            let promise;
            try {
                promise = video.play();
            } catch (error) {
                fail('Não foi possível iniciar a reprodução', session);
                return;
            }

            if (promise && typeof promise.catch === 'function') {
                promise.catch(function (error) {
                    if (session !== generation) return;

                    if (error && error.name === 'AbortError') {
                        // Normal quando o usuário clica novamente durante uma troca de fonte.
                        return;
                    }
                    if (error && error.name === 'NotAllowedError') {
                        playbackBlocked = true;
                        clearStallTimer();
                        setStatus('A reprodução automática foi bloqueada. Clique em Reproduzir no vídeo.');
                        return;
                    }
                    fail('O navegador não conseguiu reproduzir o vídeo', session);
                });
            }
        }

        function loadSource(source) {
            const session = ++generation;
            clearReconnectTimer();
            currentSource = source;
            failureHandled = false;
            playbackBlocked = false;

            destroyPlayer();

            if (!source || !source.url) {
                setStatus('Nenhum endereço HLS configurado. Configure a transmissão no painel WordPress.');
                return;
            }

            setStatus('Conectando ao sinal ' + source.name + '...');
            watchForStall(session);

            if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = source.url;
                video.load();
                // Safari/iOS: aguarde metadados antes de pedir reprodução.
                video.addEventListener('loadedmetadata', function onMetadata() {
                    video.removeEventListener('loadedmetadata', onMetadata);
                    if (session === generation) playVideo(session);
                });
                return;
            }

            if (typeof Hls === 'undefined' || !Hls.isSupported()) {
                clearStallTimer();
                setStatus('O player HLS não está disponível neste navegador. Verifique a biblioteca hls.js.');
                return;
            }

            try {
                const instance = new Hls({
                    enableWorker: true,
                    maxBufferLength: 30
                });
                hls = instance;

                instance.on(Hls.Events.MEDIA_ATTACHED, function () {
                    if (session === generation) instance.loadSource(source.url);
                });

                instance.on(Hls.Events.MANIFEST_PARSED, function () {
                    if (session !== generation) return;
                    setStatus('Playlist carregada. Iniciando o sinal ' + source.name + '...');
                    playVideo(session);
                });

                instance.on(Hls.Events.ERROR, function (_event, data) {
                    if (session === generation && data && data.fatal) {
                        fail(describeHlsError(data), session);
                    }
                });

                instance.attachMedia(video);
            } catch (error) {
                fail('Erro ao inicializar o player HLS', session);
            }
        }

        video.addEventListener('playing', function () {
            playbackBlocked = false;
            clearStallTimer();
            setStatus(currentSource && currentSource.name === 'reserva'
                ? 'Transmissão ao vivo pelo sinal reserva.'
                : 'Transmissão ao vivo.');
        });

        video.addEventListener('waiting', function () {
            if (!playbackBlocked && !failureHandled) {
                setStatus('Aguardando dados da transmissão...');
                watchForStall(generation);
            }
        });

        video.addEventListener('stalled', function () {
            if (!playbackBlocked && !failureHandled) watchForStall(generation);
        });

        video.addEventListener('timeupdate', function () {
            if (!video.paused && video.readyState >= 2) {
                clearStallTimer();
            }
        });

        video.addEventListener('error', function () {
            if (video.canPlayType('application/vnd.apple.mpegurl')) {
                fail('Falha ao carregar o vídeo HLS nativo', generation);
            }
        });

        retry.addEventListener('click', function () {
            loadSource(sources[0].url ? sources[0] : sources[1]);
        });

        window.addEventListener('pagehide', function () {
            clearReconnectTimer();
            generation++;
            destroyPlayer();
        });

        loadSource(sources[0].url ? sources[0] : sources[1]);
    });
}());
