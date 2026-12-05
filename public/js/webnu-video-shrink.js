/*
 * Webnu: vídeo de plato listo para subir desde el móvil.
 *
 * Un vídeo grabado con el móvil pesa decenas de MB. Antes de subirlo, lo
 * recomprimimos en el propio navegador: máx. 1280 px en el lado largo, sin
 * sonido, ~2 Mbps y como mucho los primeros N segundos. Luego cambiamos el
 * archivo del input y dejamos que siga el flujo normal (tarjeta del plato,
 * formulario de añadir o editar).
 *
 * Si el navegador no puede comprimir, sube el original si cabe en el límite;
 * si no cabe, lo dice claro y no sube nada.
 */
(function () {
    'use strict';

    var cfg = window.WebnuVideoShrink || {};
    var MAX_SECONDS = cfg.maxSeconds || 20;
    var MAX_BYTES = (cfg.maxKb || 15360) * 1024;
    var SMALL_ENOUGH = 4 * 1024 * 1024;
    var LONG_SIDE = 1280;
    var SHORT_SIDE = 720;
    var BITRATE = 2000000;
    var DONE_FLAG = 'wnShrunk';

    var SELECTOR = 'input[type="file"][accept^="video"], input[data-product-video-input]';

    function supported() {
        return typeof MediaRecorder !== 'undefined'
            && typeof HTMLCanvasElement !== 'undefined'
            && typeof HTMLCanvasElement.prototype.captureStream === 'function'
            && typeof DataTransfer !== 'undefined';
    }

    function pickMime() {
        var list = [
            'video/mp4;codecs=avc1.42E01E',
            'video/mp4;codecs=avc1',
            'video/mp4',
            'video/webm;codecs=vp9',
            'video/webm;codecs=vp8',
            'video/webm'
        ];
        for (var i = 0; i < list.length; i++) {
            if (MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(list[i])) return list[i];
        }
        return '';
    }

    function mb(bytes) {
        return (bytes / 1024 / 1024).toFixed(bytes < 10 * 1024 * 1024 ? 1 : 0).replace('.', ',');
    }

    /* ---------- Aviso con progreso ---------- */
    var box;
    function showProgress(text) {
        if (!box) {
            box = document.createElement('div');
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            box.className = 'wn-video-shrink';
            box.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:20000;'
                + 'background:#0a1433;color:#fff;padding:12px 18px;border-radius:12px;font-size:14px;'
                + 'box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:calc(100vw - 32px);text-align:center';
            document.body.appendChild(box);
        }
        box.textContent = text;
        box.hidden = false;
    }
    function hideProgress() {
        if (box) box.hidden = true;
    }
    var noteTimer;
    function notify(kind, text) {
        if (typeof toastr !== 'undefined' && toastr[kind]) {
            toastr[kind](text);
            return;
        }
        showProgress(text);
        clearTimeout(noteTimer);
        noteTimer = setTimeout(hideProgress, 7000);
    }

    /* ---------- Compresión ---------- */
    function readDuration(file) {
        return new Promise(function (resolve) {
            var v = document.createElement('video');
            v.preload = 'metadata';
            v.muted = true;
            var url = URL.createObjectURL(file);
            var done = false;
            function finish(d) {
                if (done) return;
                done = true;
                clearTimeout(t);
                URL.revokeObjectURL(url);
                resolve(d);
            }
            // Algunos navegadores (iOS) no cargan metadatos de un vídeo fuera del documento: no esperamos para siempre.
            var t = setTimeout(function () { finish(null); }, 8000);
            v.onloadedmetadata = function () { finish(isFinite(v.duration) ? v.duration : null); };
            v.onerror = function () { finish(null); };
            v.src = url;
        });
    }

    function shrink(file, onProgress) {
        return new Promise(function (resolve, reject) {
            var mime = pickMime();
            if (!mime) { reject(new Error('sin formato')); return; }

            var url = URL.createObjectURL(file);
            var video = document.createElement('video');
            video.muted = true;
            video.defaultMuted = true;
            video.playsInline = true;
            video.setAttribute('playsinline', '');
            video.setAttribute('muted', '');
            video.preload = 'auto';
            // En el DOM pero invisible: Safari no decodifica vídeos fuera del documento.
            video.style.cssText = 'position:fixed;left:-9999px;top:0;width:2px;height:2px;opacity:0.01;pointer-events:none';
            document.body.appendChild(video);

            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d');
            var recorder, chunks = [], finished = false, limit = MAX_SECONDS, timer;

            function cleanup() {
                clearTimeout(timer);
                try { video.pause(); } catch (e) {}
                video.removeAttribute('src');
                video.load();
                video.remove();
                URL.revokeObjectURL(url);
            }

            function fail(err) {
                if (finished) return;
                finished = true;
                if (recorder && recorder.state !== 'inactive') {
                    recorder.onstop = null;
                    try { recorder.stop(); } catch (e) {}
                }
                cleanup();
                reject(err);
            }

            function stop() {
                if (finished) return;
                finished = true;
                try { video.pause(); } catch (e) {}
                if (recorder && recorder.state !== 'inactive') recorder.stop();
            }

            function draw() {
                if (finished) return;
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                var t = video.currentTime || 0;
                onProgress(Math.min(99, Math.round((t / limit) * 100)));
                if (t >= limit || video.ended) { stop(); return; }
                if (video.requestVideoFrameCallback) {
                    video.requestVideoFrameCallback(draw);
                } else {
                    requestAnimationFrame(draw);
                }
            }

            video.onerror = function () { fail(new Error('no se pudo leer el vídeo')); };
            video.onloadedmetadata = function () {
                var w = video.videoWidth, h = video.videoHeight;
                if (!w || !h) { fail(new Error('sin dimensiones')); return; }
                limit = Math.min(MAX_SECONDS, isFinite(video.duration) ? video.duration : MAX_SECONDS);
                var portrait = h > w;
                var maxW = portrait ? SHORT_SIDE : LONG_SIDE;
                var maxH = portrait ? LONG_SIDE : SHORT_SIDE;
                var scale = Math.min(1, maxW / w, maxH / h);
                canvas.width = Math.max(2, Math.round(w * scale / 2) * 2);
                canvas.height = Math.max(2, Math.round(h * scale / 2) * 2);

                var stream = canvas.captureStream(30);
                try {
                    recorder = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: BITRATE });
                } catch (e) {
                    fail(e);
                    return;
                }
                recorder.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
                recorder.onstop = function () {
                    cleanup();
                    var type = (recorder.mimeType || mime).split(';')[0];
                    var ext = type.indexOf('mp4') !== -1 ? 'mp4' : 'webm';
                    var base = (file.name || 'video').replace(/\.[^.]+$/, '') || 'video';
                    resolve(new File(chunks, base + '.' + ext, { type: type, lastModified: Date.now() }));
                };
                recorder.onerror = function (e) { fail(e.error || new Error('error al grabar')); };

                video.onended = stop;
                function begin() {
                    if (finished) return;
                    // Grabamos cuando ya hay imagen: así el vídeo no empieza con fotogramas negros.
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    recorder.start(1000);
                    draw();
                }
                var p = video.play();
                if (p && p.then) {
                    p.then(begin, fail);
                } else {
                    begin();
                }
                // Red de seguridad: si el vídeo se queda parado (app en segundo plano), no subimos uno cortado.
                timer = setTimeout(function () {
                    if ((video.currentTime || 0) < limit - 1) {
                        fail(new Error('el vídeo se quedó parado'));
                    } else {
                        stop();
                    }
                }, (limit + 15) * 1000);
            };
            video.src = url;
        });
    }

    /* ---------- Interceptar la elección del vídeo ---------- */
    function replaceFile(input, file) {
        var dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
    }

    function redispatch(input) {
        input.dataset[DONE_FLAG] = '1';
        input.dispatchEvent(new Event('change', { bubbles: true }));
        delete input.dataset[DONE_FLAG];
    }

    function tooBig(input, file) {
        notify('error', 'El vídeo pesa ' + mb(file.size) + ' MB y el máximo es ' + mb(MAX_BYTES)
            + ' MB. Graba uno más corto (hasta ' + MAX_SECONDS + ' segundos).');
        input.value = '';
    }

    async function handle(input, file) {
        input.disabled = true;
        input.dataset.wnBusy = '1';
        try {
            var duration = await readDuration(file);
            var fitsAsIs = file.size <= SMALL_ENOUGH && (duration === null || duration <= MAX_SECONDS + 0.5);

            if (fitsAsIs || !supported()) {
                if (file.size > MAX_BYTES) { tooBig(input, file); return; }
                redispatch(input);
                return;
            }

            showProgress('Preparando el vídeo… 0 %');
            var out;
            try {
                out = await shrink(file, function (pct) { showProgress('Preparando el vídeo… ' + pct + ' %'); });
            } catch (e) {
                out = null;
            }
            hideProgress();

            // Si mientras tanto se cerró el formulario o se eligió otro archivo, no tocamos nada.
            if (!input.isConnected || !input.files || input.files[0] !== file) return;

            if (out && out.size > 0 && out.size < file.size) {
                if (out.size > MAX_BYTES) { tooBig(input, out); return; }
                replaceFile(input, out);
                if (duration !== null && duration > MAX_SECONDS + 0.5) {
                    notify('info', 'Hemos usado los primeros ' + MAX_SECONDS + ' segundos del vídeo.');
                }
                redispatch(input);
                return;
            }

            if (file.size > MAX_BYTES) { tooBig(input, file); return; }
            redispatch(input);
        } finally {
            input.disabled = false;
            delete input.dataset.wnBusy;
        }
    }

    // En captura: llega antes que los demás manejadores, que reciben el vídeo ya comprimido.
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || !input.matches || !input.matches(SELECTOR)) return;
        if (input.dataset[DONE_FLAG] === '1') return;
        if (!input.files || !input.files[0]) return;
        e.stopImmediatePropagation();
        e.stopPropagation();
        handle(input, input.files[0]);
    }, true);

    // Mientras se prepara el vídeo no se puede guardar: el plato se quedaría sin él.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.querySelector && form.querySelector('[data-wn-busy="1"]')) {
            e.preventDefault();
            e.stopImmediatePropagation();
            notify('warning', 'Espera un momento: estamos preparando el vídeo.');
        }
    }, true);
    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('button[type="submit"][form]');
        if (!btn) return;
        var form = document.getElementById(btn.getAttribute('form'));
        if (form && form.querySelector('[data-wn-busy="1"]')) {
            e.preventDefault();
            e.stopImmediatePropagation();
            notify('warning', 'Espera un momento: estamos preparando el vídeo.');
        }
    }, true);

    window.WebnuVideoShrink = Object.assign(cfg, { shrink: shrink, supported: supported, pickMime: pickMime });
})();
