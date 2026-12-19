{{--
  checkin: $identifyUrl, $recordUrl — «Davomat qilish» → to‘liq ekran modal → Suratga olish → Kirish/Chiqish
  register: $postUrl — kamera kartochkada (kam ishlatiladi)
--}}
@include('partials.face_api_assets')

@php
    $mode = $mode ?? 'checkin';
    $btnLabel = $mode === 'register' ? 'Yuzni saqlash' : 'Davomat qilish';
    $cardTitle = $cardTitle ?? ($mode === 'register' ? 'Yuzni ro\'yxatdan o\'tkazish' : 'Kamera bilan davomat');
    $attendanceTbodyRefreshUrl = $attendanceTbodyRefreshUrl ?? null;
@endphp
<div
    class="face-tool card"
    style="margin-bottom: 28px;"
    data-face-tool
    data-mode="{{ $mode }}"
    data-csrf="{{ csrf_token() }}"
    @if($mode === 'checkin')
        data-identify-url="{{ $identifyUrl }}"
        data-record-url="{{ $recordUrl }}"
        @if($attendanceTbodyRefreshUrl)
            data-attendance-tbody-url="{{ $attendanceTbodyRefreshUrl }}"
            data-attendance-tbody-selector="#dashboard-attendance-tbody"
        @endif
    @else
        data-post-url="{{ $postUrl }}"
    @endif
>
    <h2 style="margin-top: 0;">{{ $cardTitle }}</h2>
    <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0;">
        @if(isset($intro))
            {{ $intro }}
        @elseif($mode === 'register')
            Yuzni kameraga qarating, keyin tugmani bosing.
        @else
            «Davomat qilish» ni bosing — to‘liq ekranda kamera ochiladi, «Suratga olish» bosing, yuz tanilgach kirish yoki chiqishni tanlang.
        @endif
    </p>

    @if($mode === 'register')
    <div data-face-video-wrap style="position: relative; max-width: 100%; width: 100%; max-width: 420px; margin: 16px 0;">
        <video data-face-video autoplay muted playsinline playsInline style="width: 100%; border-radius: var(--radius-sm); background: #111;"></video>
    </div>
    <p data-face-progress style="min-height: 1.4em; margin: 0 0 12px; color: var(--muted); font-size: 0.95rem;"></p>
    <div class="flex" style="gap: 12px; flex-wrap: wrap; align-items: center;">
        <button type="button" class="btn btn-primary" data-face-davomat style="min-height: 48px;">{{ $btnLabel }}</button>
        <span data-face-status style="color: var(--muted); font-size: 0.95rem;"></span>
    </div>
    @else
    <p data-face-status style="color: var(--muted); font-size: 0.95rem; margin: 0 0 8px;"></p>
    <button type="button" class="btn btn-primary" data-face-open-modal style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 54px; font-size: 1.05rem; font-weight: 700; border-radius: var(--radius-sm);">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
        {{ $btnLabel }}
    </button>
    @if(!empty($withManualLink) || !empty($withExtraPay))
        <div style="text-align:center; margin-top: 12px; display:flex; flex-direction:column; gap:6px; align-items:center;">
            @if(!empty($withExtraPay))
                <button type="button" class="btn btn-secondary" data-extra-pay-open style="min-height: 44px; min-width: 220px; font-weight: 700;">
                    Qo‘shimcha haq
                </button>
            @endif
            @if(!empty($withManualLink))
                <button type="button" class="btn btn-linkish" data-face-open-manual style="min-height: 36px;">
                    Qo‘lda davomat
                </button>
            @endif
        </div>
    @endif

<div class="face-checkin-modal" data-face-modal hidden aria-hidden="true">
    <div class="face-checkin-modal__backdrop" data-face-modal-backdrop></div>
    <div class="face-checkin-modal__panel" role="dialog" aria-modal="true" aria-labelledby="face-modal-title">
        <button type="button" class="face-checkin-modal__close" data-face-modal-close aria-label="Yopish">&times;</button>
        <button type="button" class="face-checkin-modal__flip" data-face-flip-camera aria-label="Kamerani almashtirish" title="Old / orqa kamera">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 3h5v5"/><path d="M8 21H3v-5"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        </button>
        <h2 id="face-modal-title" class="face-checkin-modal__title">Davomat</h2>
        <div class="face-checkin-modal__video-area">
            <video data-face-modal-video autoplay muted playsinline style="width: 100%; height: 100%; object-fit: cover; background: #0f172a;"></video>
            <canvas data-face-snap-canvas hidden style="display:none;"></canvas>
            <div class="face-checkin-modal__busy" data-face-busy hidden>
                <div class="face-checkin-modal__spinner" aria-hidden="true"></div>
                <p class="face-checkin-modal__busy-text" data-face-busy-text>Yuklanmoqda…</p>
            </div>
            <div class="face-checkin-modal__blur" data-face-modal-blur hidden></div>
            <div class="face-checkin-modal__choice" data-face-choice hidden>
                <p class="face-checkin-modal__emp" data-face-chosen-label></p>
                <p class="face-checkin-modal__hint">Kirish yoki chiqishni tanlang</p>
                <div class="face-checkin-modal__actions">
                    <button type="button" class="btn btn-success face-checkin-modal__bigbtn" data-face-entry>Kirish</button>
                    <button type="button" class="btn face-checkin-modal__bigbtn face-checkin-modal__bigbtn--exit" data-face-exit>Chiqish</button>
                </div>
            </div>
        </div>
        <div class="face-checkin-modal__footer">
            <p data-face-progress class="face-checkin-modal__progress"></p>
            <button type="button" class="btn btn-primary face-checkin-modal__capture" data-face-capture disabled>Yuklanmoqda…</button>
        </div>
    </div>
</div>
@endif
</div>

@if($mode === 'checkin')
<style>
.face-checkin-modal[hidden] { display: none !important; }
.face-checkin-modal {
    position: fixed;
    inset: 0;
    z-index: 10000;
    display: flex;
    align-items: stretch;
    justify-content: center;
    padding: env(safe-area-inset-top, 0) env(safe-area-inset-right, 0) env(safe-area-inset-bottom, 0) env(safe-area-inset-left, 0);
}
.face-checkin-modal__backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.88);
}
.face-checkin-modal__panel {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 100%;
    height: 100%;
    max-height: 100%;
    display: flex;
    flex-direction: column;
    background: #0f172a;
    box-shadow: 0 0 0 1px rgba(255,255,255,0.06);
}
.face-checkin-modal__close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 5;
    width: 44px;
    height: 44px;
    border: none;
    border-radius: 50%;
    background: rgba(0,0,0,0.45);
    color: #fff;
    font-size: 28px;
    line-height: 1;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.face-checkin-modal__flip {
    position: absolute;
    top: 12px;
    left: 12px;
    z-index: 5;
    width: 44px;
    height: 44px;
    border: none;
    border-radius: 50%;
    background: rgba(0,0,0,0.45);
    color: #fff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.face-checkin-modal__flip:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}
.face-checkin-modal__video-area video.face-mirror {
    transform: scaleX(-1);
}
.face-checkin-modal__title {
    margin: 0;
    padding: 16px 52px 8px 52px;
    font-size: 1.1rem;
    color: #f8fafc;
    font-weight: 600;
    text-align: center;
}
.face-checkin-modal__video-area {
    flex: 1;
    min-height: 0;
    position: relative;
    overflow: hidden;
}
/* display:flex klassda [hidden] ni e'tiborsiz qoldirmaslik (Safari/iOS) */
.face-checkin-modal__busy {
    position: absolute;
    inset: 0;
    z-index: 4;
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    background: rgba(15, 23, 42, 0.72);
    padding: 24px;
    text-align: center;
}
.face-checkin-modal__busy:not([hidden]) {
    display: flex;
}
.face-checkin-modal__busy[hidden] {
    display: none !important;
}
.face-checkin-modal__spinner {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 3px solid rgba(148, 163, 184, 0.35);
    border-top-color: #93c5fd;
    animation: face-spin 0.75s linear infinite;
}
@keyframes face-spin {
    to { transform: rotate(360deg); }
}
.face-checkin-modal__busy-text {
    margin: 0;
    color: #e2e8f0;
    font-size: 1rem;
    font-weight: 600;
    max-width: 280px;
    line-height: 1.4;
}
.face-checkin-modal__blur {
    position: absolute;
    inset: 0;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    background: rgba(15, 23, 42, 0.35);
    z-index: 2;
}
.face-checkin-modal__blur[hidden] {
    display: none !important;
}
.face-checkin-modal__blur:not([hidden]) {
    display: block;
}
.face-checkin-modal__choice {
    position: absolute;
    inset: 0;
    z-index: 3;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    text-align: center;
}
.face-checkin-modal__choice[hidden] {
    display: none !important;
}
.face-checkin-modal__choice:not([hidden]) {
    display: flex;
}
.face-checkin-modal__emp {
    margin: 0 0 8px;
    font-size: 1.35rem;
    font-weight: 700;
    color: #f8fafc;
}
.face-checkin-modal__hint {
    margin: 0 0 28px;
    font-size: 0.95rem;
    color: rgba(248, 250, 252, 0.85);
}
.face-checkin-modal__actions {
    display: flex;
    flex-direction: column;
    gap: 14px;
    width: 100%;
    max-width: 320px;
}
.face-checkin-modal__bigbtn {
    width: 100%;
    min-height: 56px;
    font-size: 1.15rem !important;
    font-weight: 600 !important;
    border-radius: var(--radius-sm) !important;
}
.face-checkin-modal__bigbtn--exit {
    background: #b45309 !important;
    color: #fff !important;
    border: none !important;
}
.face-checkin-modal__footer {
    padding: 16px;
    padding-bottom: max(16px, env(safe-area-inset-bottom));
    background: #1e293b;
    border-top: 1px solid rgba(255,255,255,0.08);
}
.face-checkin-modal__progress {
    min-height: 1.35em;
    margin: 0 0 12px;
    font-size: 0.95rem;
    color: #94a3b8;
    text-align: center;
}
.face-checkin-modal__capture {
    width: 100%;
    min-height: 52px;
    font-size: 1.05rem !important;
    font-weight: 600 !important;
}
.face-checkin-modal__capture:disabled {
    opacity: 0.65;
    cursor: wait;
}
</style>
@endif

@push('scripts')
<script>
(function() {
    function modelBase() {
        return window.HDR_FACE_MODEL_URL || '';
    }

    function ensureFaceModels() {
        if (window.__hdrFaceModelsPromise) return window.__hdrFaceModelsPromise;
        window.__hdrFaceModelsPromise = new Promise(function(resolve, reject) {
            var tries = 0;
            function waitApi() {
                if (typeof faceapi !== 'undefined' && faceapi.nets) return resolve();
                if (++tries > 80) return reject(new Error('faceapi-missing'));
                setTimeout(waitApi, 50);
            }
            waitApi();
        }).then(function() {
            var base = modelBase();
            return faceapi.nets.ssdMobilenetv1.loadFromUri(base)
                .then(function() { return faceapi.nets.faceLandmark68Net.loadFromUri(base); })
                .then(function() { return faceapi.nets.faceRecognitionNet.loadFromUri(base); });
        });
        return window.__hdrFaceModelsPromise;
    }
    // Sahifa ochilganda fonda yuklash (kamera bosilishini kutmasdan)
    try { ensureFaceModels(); } catch (e) {}

    function setStatus(el, text, isError) {
        if (!el) return;
        el.textContent = text || '';
        el.style.color = isError ? 'var(--danger)' : 'var(--muted)';
    }

    function setProg(el, text, isError) {
        if (!el) return;
        el.textContent = text || '';
        el.style.color = isError ? '#f87171' : '#94a3b8';
    }

    function jsonFetch(url, csrf, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(body)
        }).then(function(r) { return r.json(); });
    }

    function refreshAttendanceTbody(url, selector) {
        if (!url || !selector) return Promise.resolve();
        return fetch(url, {
            headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.text(); }).then(function(html) {
            var el = document.querySelector(selector);
            if (el) el.innerHTML = html;
        }).catch(function() {});
    }

    function initCheckinModal(root, csrf, identifyUrl, recordUrl, tbodyUrl, tbodySelector) {
        var openBtn = root.querySelector('[data-face-open-modal]');
        var modal = root.querySelector('[data-face-modal]');
        if (!openBtn || !modal) return;

        var video = modal.querySelector('[data-face-modal-video]');
        var snapCanvas = modal.querySelector('[data-face-snap-canvas]');
        var progressEl = modal.querySelector('[data-face-progress]');
        var captureBtn = modal.querySelector('[data-face-capture]');
        var busyEl = modal.querySelector('[data-face-busy]');
        var busyTextEl = modal.querySelector('[data-face-busy-text]');
        var blurEl = modal.querySelector('[data-face-modal-blur]');
        var choiceBox = modal.querySelector('[data-face-choice]');
        var chosenLabel = modal.querySelector('[data-face-chosen-label]');
        var closeBtn = modal.querySelector('[data-face-modal-close]');
        var backdrop = modal.querySelector('[data-face-modal-backdrop]');
        var entryBtn = modal.querySelector('[data-face-entry]');
        var exitBtn = modal.querySelector('[data-face-exit]');
        var flipBtn = modal.querySelector('[data-face-flip-camera]');
        var statusEl = root.querySelector('[data-face-status]');

        var streamReady = false;
        var modelsReady = false;
        var pendingDescriptor = null;
        var facingMode = 'user'; // user = selfie, environment = orqa
        var switchingCamera = false;
        var capturing = false;

        function setBusy(on, text) {
            if (busyTextEl && text) busyTextEl.textContent = text;
            if (busyEl) busyEl.hidden = !on;
        }

        function setCaptureReady(ready, label) {
            if (!captureBtn) return;
            captureBtn.disabled = !ready;
            captureBtn.textContent = label || (ready ? 'Suratga olish' : 'Yuklanmoqda…');
        }

        function grabFrame() {
            if (!video || !snapCanvas) return video;
            var w = video.videoWidth || 640;
            var h = video.videoHeight || 480;
            if (w < 2 || h < 2) return video;
            snapCanvas.width = w;
            snapCanvas.height = h;
            var ctx = snapCanvas.getContext('2d', { willReadFrequently: true });
            if (!ctx) return video;
            if (facingMode === 'user') {
                ctx.save();
                ctx.translate(w, 0);
                ctx.scale(-1, 1);
                ctx.drawImage(video, 0, 0, w, h);
                ctx.restore();
            } else {
                ctx.drawImage(video, 0, 0, w, h);
            }
            return snapCanvas;
        }

        function detectFace(input) {
            if (typeof faceapi === 'undefined' || !faceapi.detectSingleFace) {
                return Promise.reject(new Error('faceapi-missing'));
            }
            var task = faceapi.detectSingleFace(input, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.45 }));
            if (!task || typeof task.withFaceLandmarks !== 'function') {
                return Promise.reject(new Error('faceapi-missing'));
            }
            return Promise.resolve(task.withFaceLandmarks().withFaceDescriptor());
        }

        function stopStream() {
            if (!video || !video.srcObject) return;
            video.srcObject.getTracks().forEach(function(t) { t.stop(); });
            video.srcObject = null;
            streamReady = false;
        }

        function applyMirror() {
            if (!video) return;
            if (facingMode === 'user') video.classList.add('face-mirror');
            else video.classList.remove('face-mirror');
        }

        function startCam() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                return Promise.reject(Object.assign(new Error('no-mediaDevices'), { name: 'NotSupportedError' }));
            }
            if (typeof window.isSecureContext !== 'undefined' && !window.isSecureContext) {
                return Promise.reject(Object.assign(new Error('insecure'), { name: 'SecurityError' }));
            }
            stopStream();
            applyMirror();
            // Eng sodda so‘rov — brauzer ruxsat dialogini ishonchli ochadi
            return navigator.mediaDevices.getUserMedia({ video: true, audio: false })
                .catch(function() {
                    return navigator.mediaDevices.getUserMedia({
                        video: { facingMode: facingMode },
                        audio: false
                    });
                })
                .catch(function() {
                    return navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: facingMode } },
                        audio: false
                    });
                })
                .then(function(stream) {
                    video.srcObject = stream;
                    return video.play().catch(function() { return null; }).then(function() {
                        streamReady = true;
                        applyMirror();
                    });
                });
        }

        function cameraErrorMessage(err) {
            var name = (err && err.name) || '';
            var msg = (err && err.message) || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                return 'Kamera ruxsati rad etildi. Brauzer manzil qatori yonidagi qulf → Kamera → Ruxsat.';
            }
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                return 'Kamera topilmadi. Qurilmada kamera borligini tekshiring.';
            }
            if (name === 'NotReadableError' || name === 'TrackStartError') {
                return 'Kamera band. Boshqa ilovani yoping va qayta urinib ko‘ring.';
            }
            if (name === 'SecurityError' || msg === 'insecure') {
                return 'Kamera uchun HTTPS kerak. https://hr.alfapos.uz orqali kiring.';
            }
            if (name === 'NotSupportedError' || msg === 'no-mediaDevices') {
                return 'Bu brauzer kamerani qo‘llab-quvvatlamaydi.';
            }
            if (msg === 'faceapi-missing' || msg.indexOf('fetch') !== -1) {
                return 'Yuz modellari yuklanmadi. Internetni tekshirib sahifani yangilang.';
            }
            return 'Kamera ochilmadi' + (name ? ' (' + name + ')' : '') + '. Ruxsatni tekshiring.';
        }

        function resetModalUi() {
            pendingDescriptor = null;
            capturing = false;
            modelsReady = false;
            if (blurEl) { blurEl.hidden = true; }
            if (choiceBox) { choiceBox.hidden = true; }
            setBusy(false);
            setCaptureReady(false, 'Yuklanmoqda…');
            if (captureBtn) captureBtn.hidden = false;
            if (flipBtn) flipBtn.disabled = false;
            setProg(progressEl, '');
            if (entryBtn) entryBtn.disabled = false;
            if (exitBtn) exitBtn.disabled = false;
        }

        function closeModal() {
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            stopStream();
            resetModalUi();
        }

        function openModal() {
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            resetModalUi();
            setStatus(statusEl, '');
            setBusy(true, 'Tayyorlanmoqda…');
        }

        function showChoice(empName) {
            if (chosenLabel) chosenLabel.textContent = empName || 'Hodim';
            if (blurEl) blurEl.hidden = false;
            if (choiceBox) choiceBox.hidden = false;
            if (captureBtn) captureBtn.hidden = true;
            if (flipBtn) flipBtn.disabled = true;
        }

        if (flipBtn) {
            flipBtn.addEventListener('click', function() {
                if (switchingCamera || !streamReady) return;
                if (choiceBox && !choiceBox.hidden) return;
                switchingCamera = true;
                flipBtn.disabled = true;
                facingMode = facingMode === 'user' ? 'environment' : 'user';
                var label = facingMode === 'user' ? 'Selfi kamera' : 'Orqa kamera';
                setProg(progressEl, label + ' ochilmoqda…');
                startCam()
                    .then(function() {
                        setProg(progressEl, label + ' tayyor. «Suratga olish» ni bosing.');
                        flipBtn.disabled = false;
                        switchingCamera = false;
                    })
                    .catch(function() {
                        // Orqaga qaytarish
                        facingMode = facingMode === 'user' ? 'environment' : 'user';
                        setProg(progressEl, 'Bu kamerani ochib bo‘lmadi. Boshqa kamerani sinab ko‘ring.', true);
                        startCam().finally(function() {
                            flipBtn.disabled = false;
                            switchingCamera = false;
                        });
                    });
            });
        }

        function requestGpsPermission() {
            return new Promise(function(resolve) {
                if (!navigator.geolocation) {
                    resolve({ ok: false, message: 'Brauzer GPS ni qo‘llab-quvvatlamaydi.' });
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    function(pos) {
                        resolve({
                            ok: true,
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude
                        });
                    },
                    function(err) {
                        var msg = 'Joylashuv ruxsati kerak. Brauzer so‘rovida «Ruxsat» ni bosing.';
                        if (err && err.code === 1) msg = 'Joylashuv ruxsati rad etildi. Brauzer sozlamalaridan GPS ni yoqing.';
                        else if (err && err.code === 2) msg = 'Joylashuv aniqlanmadi. GPS yoqilganini tekshiring.';
                        else if (err && err.code === 3) msg = 'Joylashuv vaqti tugadi. Qayta urinib ko‘ring.';
                        resolve({ ok: false, message: msg });
                    },
                    { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
                );
            });
        }

        function recordEvent(eventType) {
            if (!pendingDescriptor) return;
            if (entryBtn) entryBtn.disabled = true;
            if (exitBtn) exitBtn.disabled = true;
            setProg(progressEl, 'Joylashuv ruxsati so‘ralmoqda…');

            requestGpsPermission()
                .then(function(coords) {
                    if (!coords.ok) {
                        setProg(progressEl, coords.message, true);
                        if (entryBtn) entryBtn.disabled = false;
                        if (exitBtn) exitBtn.disabled = false;
                        return null;
                    }
                    setProg(progressEl, 'Saqlanmoqda…');
                    return jsonFetch(recordUrl, csrf, {
                        descriptor: pendingDescriptor,
                        event_type: eventType,
                        latitude: coords.latitude,
                        longitude: coords.longitude
                    });
                })
                .then(function(data) {
                    if (!data) return null;
                    if (data.ok) {
                        var msg = (data.employee && data.employee.full_name ? data.employee.full_name + ' — ' : '') +
                            (eventType === 'entry' ? 'kirish' : 'chiqish') + ' yozildi';
                        setStatus(statusEl, msg, false);
                        if (statusEl) statusEl.style.color = 'var(--success)';
                        return refreshAttendanceTbody(tbodyUrl, tbodySelector).then(function() { return data; });
                    }
                    setProg(progressEl, data.message || 'Xato', true);
                    if (entryBtn) entryBtn.disabled = false;
                    if (exitBtn) exitBtn.disabled = false;
                    return null;
                })
                .then(function(data) {
                    if (data && data.ok) {
                        closeModal();
                        if (data.extra_pay && window.HdrExtraPay && typeof window.HdrExtraPay.showSettlement === 'function') {
                            window.HdrExtraPay.showSettlement(data.extra_pay);
                        }
                    }
                })
                .catch(function() {
                    setProg(progressEl, 'Tarmoq xatosi.', true);
                    if (entryBtn) entryBtn.disabled = false;
                    if (exitBtn) exitBtn.disabled = false;
                });
        }

        openBtn.addEventListener('click', function() {
            openModal();
            // Muhim: getUserMedia darhol — keyin modellar (alohida xato).
            setBusy(true, 'Kamera ochilmoqda…');
            setProg(progressEl, 'Kamera ruxsati so‘ralmoqda…');
            setCaptureReady(false, 'Kamera ochilmoqda…');

            startCam()
                .then(function() {
                    setBusy(true, 'Yuz modellari yuklanmoqda…');
                    setProg(progressEl, 'Kamera ochildi. Modellar yuklanmoqda…');
                    setCaptureReady(false, 'Modellar yuklanmoqda…');
                    return ensureFaceModels().then(function() {
                        modelsReady = true;
                    });
                })
                .then(function() {
                    setBusy(false);
                    setCaptureReady(true, 'Suratga olish');
                    setProg(progressEl, 'Tayyor. «Suratga olish» ni bosing.');
                })
                .catch(function(err) {
                    setBusy(false);
                    if (streamReady) {
                        // Kamera ochiq — bu kamera emas, model xatosi (ilgari TypeError shu yerda chiqardi)
                        window.__hdrFaceModelsPromise = null; // qayta urinish uchun
                        setProg(
                            progressEl,
                            'Kamera ochildi, lekin yuz modellari yuklanmadi. «Suratga olish»ni yana bosing.',
                            true
                        );
                        // Capture bosilganda ensureFaceModels qayta urinadi
                        modelsReady = false;
                        setCaptureReady(true, 'Suratga olish');
                        return;
                    }
                    setProg(progressEl, cameraErrorMessage(err), true);
                    setCaptureReady(false, 'Qayta urinib ko‘ring');
                });
        });

        if (captureBtn) captureBtn.addEventListener('click', function() {
            if (capturing) return;
            if (!streamReady || !video) {
                setProg(progressEl, 'Kamera tayyor emas.', true);
                return;
            }
            capturing = true;
            setCaptureReady(false, 'Tahlil qilinmoqda…');
            setBusy(true, modelsReady ? 'Surat olindi — yuz aniqlanmoqda…' : 'Modellar yuklanmoqda…');
            setProg(progressEl, modelsReady ? 'Yuz aniqlanmoqda…' : 'Modellar yuklanmoqda, keyin yuz aniqlanadi…');
            if (flipBtn) flipBtn.disabled = true;

            var frame = grabFrame();
            ensureFaceModels()
                .then(function() {
                    modelsReady = true;
                    setBusy(true, 'Surat olindi — yuz aniqlanmoqda…');
                    setProg(progressEl, 'Yuz aniqlanmoqda…');
                    return detectFace(frame);
                })
                .then(function(det) {
                    if (!det) {
                        setBusy(false);
                        setProg(progressEl, 'Yuz topilmadi. Yuzni kameraga tuting va qayta urinib ko‘ring.', true);
                        setCaptureReady(true, 'Suratga olish');
                        capturing = false;
                        if (flipBtn) flipBtn.disabled = false;
                        return null;
                    }
                    var descriptor = Array.prototype.slice.call(det.descriptor);
                    setBusy(true, 'Hodim bazada qidirilmoqda…');
                    setProg(progressEl, 'Hodim qidirilmoqda…');
                    setCaptureReady(false, 'Qidirilmoqda…');
                    return jsonFetch(identifyUrl, csrf, { descriptor: descriptor }).then(function(data) {
                        return { data: data, descriptor: descriptor };
                    });
                })
                .then(function(res) {
                    if (!res) return;
                    var data = res.data;
                    var descriptor = res.descriptor;
                    setBusy(false);
                    if (!data.ok) {
                        setProg(progressEl, data.message || 'Topilmadi', true);
                        setCaptureReady(true, 'Suratga olish');
                        capturing = false;
                        if (flipBtn) flipBtn.disabled = false;
                        return;
                    }
                    pendingDescriptor = descriptor;
                    capturing = false;
                    setProg(progressEl, '');
                    showChoice(data.employee.full_name || 'Hodim');
                })
                .catch(function() {
                    setBusy(false);
                    setProg(progressEl, 'So‘rov xatosi.', true);
                    setCaptureReady(true, 'Suratga olish');
                    capturing = false;
                    if (flipBtn) flipBtn.disabled = false;
                });
        });

        if (entryBtn) entryBtn.addEventListener('click', function() { recordEvent('entry'); });
        if (exitBtn) exitBtn.addEventListener('click', function() { recordEvent('exit'); });

        function onClose() { closeModal(); }
        if (closeBtn) closeBtn.addEventListener('click', onClose);
        if (backdrop) backdrop.addEventListener('click', onClose);
    }

    function initRegister(root, video, videoWrap, progressEl, statusEl, btn, postUrl, csrf) {
        if (videoWrap) videoWrap.style.display = 'block';
        ensureFaceModels()
            .then(function() {
                setProg(progressEl, 'Kamera ochilmoqda…');
                return navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: false
                });
            })
            .then(function(stream) {
                video.srcObject = stream;
                setProg(progressEl, '');
                setStatus(statusEl, 'Tayyor.');
            })
            .catch(function() {
                setProg(progressEl, 'Kamera xato.', true);
            });

        btn.addEventListener('click', function() {
            setStatus(statusEl, 'Tekshirilmoqda…');
            ensureFaceModels()
                .then(function() {
                    return faceapi.detectSingleFace(video, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.45 }))
                        .withFaceLandmarks()
                        .withFaceDescriptor();
                })
                .then(function(det) {
                    if (!det) {
                        setStatus(statusEl, 'Yuz aniqlanmadi.', true);
                        return;
                    }
                    var descriptor = Array.prototype.slice.call(det.descriptor);
                    return jsonFetch(postUrl, csrf, { descriptor: descriptor });
                })
                .then(function(data) {
                    if (!data) return;
                    if (data.ok) {
                        setStatus(statusEl, data.message || 'Saqlandi', false);
                        statusEl.style.color = 'var(--success)';
                    } else {
                        setStatus(statusEl, data.message || 'Xato', true);
                    }
                })
                .catch(function() {
                    setStatus(statusEl, 'Xato.', true);
                });
        });
    }

    function initContainer(root) {
        if (!root || root.dataset.faceInit) return;
        root.dataset.faceInit = '1';
        var mode = root.getAttribute('data-mode') || 'checkin';
        var csrf = root.getAttribute('data-csrf');

        if (mode === 'checkin') {
            var identifyUrl = root.getAttribute('data-identify-url');
            var recordUrl = root.getAttribute('data-record-url');
            var tbodyUrl = root.getAttribute('data-attendance-tbody-url') || '';
            var tbodySelector = root.getAttribute('data-attendance-tbody-selector') || '';
            initCheckinModal(root, csrf, identifyUrl, recordUrl, tbodyUrl, tbodySelector);
        } else {
            var video = root.querySelector('[data-face-video]');
            var videoWrap = root.querySelector('[data-face-video-wrap]');
            var progressEl = root.querySelector('[data-face-progress]');
            var statusEl = root.querySelector('[data-face-status]');
            var davomatBtn = root.querySelector('[data-face-davomat]');
            var postUrl = root.getAttribute('data-post-url');
            initRegister(root, video, videoWrap, progressEl, statusEl, davomatBtn, postUrl, csrf);
        }
    }

    function boot() {
        document.querySelectorAll('[data-face-tool]').forEach(initContainer);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
</script>
@endpush
