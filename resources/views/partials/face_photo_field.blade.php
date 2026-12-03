{{--
  Hodim formasi ichida: rasm tanlash → yuz vektori → hidden face_descriptor_json
  $required: bool
--}}
@include('partials.face_api_assets')

@php
    $required = $required ?? false;
    $compact = $compact ?? false;
    $fieldId = $fieldId ?? 'face-photo-field-' . uniqid();
@endphp
<div class="face-photo-field" style="margin-bottom: 0; padding: 0;" id="{{ $fieldId }}" data-face-photo-required="{{ $required ? '1' : '0' }}">
    <div class="form-group" style="margin-bottom: 12px;">
        <label>Yuz rasmi {{ $required ? '*' : '' }}</label>
        @unless($compact)
            <p style="color: var(--muted); font-size: 0.85rem; margin: 0 0 8px;">Yuz aniq ko‘rinsin (bitta odam).</p>
        @endunless
        <input type="file" accept="image/*" capture="user" data-face-file style="max-width: 100%;">
    </div>
    <div style="margin: 0 0 8px;">
        <img data-face-preview alt="" style="display: none; max-width: 100%; max-height: 200px; border-radius: var(--radius-sm); border: 1px solid var(--border);">
    </div>
    <input type="hidden" name="face_descriptor_json" value="{{ old('face_descriptor_json') }}" data-face-hidden>
    <p data-face-status style="font-size: 0.85rem; margin: 0; color: var(--muted); min-height: 1.2em;"></p>
    @error('face_descriptor_json')
        <div style="color: var(--danger); font-size: 0.85rem; margin-top: 6px;">{{ $message }}</div>
    @enderror
</div>

@push('scripts')
<script>
(function() {
    function modelBase() {
        return window.HDR_FACE_MODEL_URL || '';
    }

    window.__hdrFaceModelsPromise = window.__hdrFaceModelsPromise || (function() {
        var base = modelBase();
        return faceapi.nets.ssdMobilenetv1.loadFromUri(base)
            .then(function() { return faceapi.nets.faceLandmark68Net.loadFromUri(base); })
            .then(function() { return faceapi.nets.faceRecognitionNet.loadFromUri(base); });
    })();

    function setStatus(box, text, isError) {
        var el = box.querySelector('[data-face-status]');
        if (!el) return;
        el.textContent = text || '';
        el.style.color = isError ? 'var(--danger)' : 'var(--muted)';
    }

    function initPhotoField(box) {
        if (!box || box.dataset.facePhotoInit) return;
        box.dataset.facePhotoInit = '1';
        var fileInp = box.querySelector('[data-face-file]');
        var hidden = box.querySelector('[data-face-hidden]');
        var preview = box.querySelector('[data-face-preview]');
        var required = box.getAttribute('data-face-photo-required') === '1';

        fileInp.addEventListener('change', function() {
            hidden.value = '';
            preview.style.display = 'none';
            preview.removeAttribute('src');
            if (!fileInp.files || !fileInp.files[0]) {
                setStatus(box, '');
                return;
            }
            setStatus(box, 'Modellar yuklanmoqda va rasm tahlil qilinmoqda…');
            window.__hdrFaceModelsPromise.then(function() {
                return faceapi.bufferToImage(fileInp.files[0]);
            }).then(function(img) {
                preview.src = img.src;
                preview.style.display = 'block';
                return faceapi.detectSingleFace(img, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.4 }))
                    .withFaceLandmarks()
                    .withFaceDescriptor();
            }).then(function(det) {
                if (!det) {
                    setStatus(box, 'Rasmda yuz topilmadi. Boshqa rasm tanlang.', true);
                    hidden.value = '';
                    return;
                }
                var arr = Array.prototype.slice.call(det.descriptor);
                hidden.value = JSON.stringify(arr);
                setStatus(box, 'Yuz tanlandi. Endi formani saqlashingiz mumkin.', false);
            }).catch(function() {
                setStatus(box, 'Xato: modellar yuklanmadi (internet /public/vendor/face-api-weights tekshiring).', true);
                hidden.value = '';
            });
        });

        var form = box.closest('form');
        if (form && required) {
            form.addEventListener('submit', function(e) {
                if (!hidden.value || hidden.value.length < 10) {
                    e.preventDefault();
                    setStatus(box, 'Avval yuz rasmini yuklang — yuz tanilishi shart.', true);
                }
            });
        }
    }

    function bootPhotoFields() {
        document.querySelectorAll('.face-photo-field').forEach(initPhotoField);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootPhotoFields);
    else bootPhotoFields();
})();
</script>
@endpush
