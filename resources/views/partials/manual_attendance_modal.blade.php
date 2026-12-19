@php
    $employees = $employees ?? collect();
    $storeUrl = $storeUrl ?? route('attendance.manual.store');
    $attendanceTbodyRefreshUrl = $attendanceTbodyRefreshUrl ?? route('dashboard.attendance.tbody');
    $openButtonPlacement = $openButtonPlacement ?? 'default';
@endphp

<div
    class="manual-attendance-wrap"
    data-manual-attendance
    data-csrf="{{ csrf_token() }}"
    data-store-url="{{ $storeUrl }}"
    data-tbody-url="{{ $attendanceTbodyRefreshUrl }}"
    data-tbody-selector="#dashboard-attendance-tbody"
>
    @if($openButtonPlacement !== 'none')
    <button
        type="button"
        class="btn btn-linkish"
        data-manual-open
        style="width: 100%; display: inline-flex; justify-content: center; margin: 0 0 22px; min-height: 40px;"
    >
        Qo‘lda davomat
    </button>
    @endif

    <div class="manual-attendance-modal" data-manual-modal hidden aria-hidden="true">
        <div class="manual-attendance-modal__backdrop" data-manual-backdrop></div>
        <div class="manual-attendance-modal__panel" role="dialog" aria-modal="true" aria-labelledby="manual-modal-title">
            <button type="button" class="manual-attendance-modal__close" data-manual-close aria-label="Yopish">&times;</button>
            <h2 id="manual-modal-title" class="manual-attendance-modal__title">Qo‘lda davomat</h2>
            <p class="manual-attendance-modal__subtitle">Hodimni tanlang va vaqtlarni kiriting</p>

            <form class="manual-attendance-modal__form" data-manual-form>
                <label class="manual-attendance-modal__label" for="manual-employee">Hodim</label>
                <select id="manual-employee" name="employee_id" class="manual-attendance-modal__select" data-manual-employee required @if($employees->isEmpty()) disabled @endif>
                    <option value="">— Tanlang —</option>
                    @foreach ($employees as $e)
                        <option value="{{ $e->id }}">{{ $e->full_name }}</option>
                    @endforeach
                </select>
                @if($employees->isEmpty())
                    <p class="manual-attendance-modal__hint" style="color: var(--danger);">Faol hodim yo‘q.</p>
                @endif

                <fieldset class="manual-attendance-modal__modes" data-manual-modes>
                    <legend class="manual-attendance-modal__legend">Qayd turi</legend>
                    <label class="manual-attendance-modal__radio">
                        <input type="radio" name="record_mode" value="pair" checked data-manual-mode>
                        <span>Kirish va chiqish</span>
                    </label>
                    <label class="manual-attendance-modal__radio">
                        <input type="radio" name="record_mode" value="entry_only" data-manual-mode>
                        <span>Faqat kirish</span>
                    </label>
                    <label class="manual-attendance-modal__radio">
                        <input type="radio" name="record_mode" value="exit_only" data-manual-mode>
                        <span>Faqat chiqish</span>
                    </label>
                </fieldset>

                <div data-manual-row-entry>
                    <label class="manual-attendance-modal__label" for="manual-entry-at">Kirish vaqti</label>
                    <input type="datetime-local" id="manual-entry-at" name="entry_at" class="manual-attendance-modal__input" data-manual-entry step="60">
                </div>
                <div data-manual-row-exit>
                    <label class="manual-attendance-modal__label" for="manual-exit-at">Chiqish vaqti</label>
                    <input type="datetime-local" id="manual-exit-at" name="exit_at" class="manual-attendance-modal__input" data-manual-exit step="60">
                </div>

                <p class="manual-attendance-modal__status" data-manual-status role="status"></p>

                <div class="manual-attendance-modal__footer">
                    <button type="submit" class="btn btn-primary manual-attendance-modal__submit" data-manual-submit @if($employees->isEmpty()) disabled @endif>
                        Saqlash
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.manual-attendance-modal[hidden] { display: none !important; }
.manual-attendance-modal {
    position: fixed;
    inset: 0;
    z-index: 10001;
    display: flex;
    align-items: stretch;
    justify-content: center;
    padding: env(safe-area-inset-top, 0) env(safe-area-inset-right, 0) env(safe-area-inset-bottom, 0) env(safe-area-inset-left, 0);
}
.manual-attendance-modal__backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.9);
}
.manual-attendance-modal__panel {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 100%;
    height: 100%;
    max-height: 100%;
    overflow: auto;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
    box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.08);
    padding: 20px 18px 28px;
    box-sizing: border-box;
}
.manual-attendance-modal__close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 5;
    width: 44px;
    height: 44px;
    border: none;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.08);
    color: #0f172a;
    font-size: 1.5rem;
    line-height: 1;
    cursor: pointer;
}
.manual-attendance-modal__title {
    margin: 8px 48px 0 0;
    font-size: 1.35rem;
    color: #0f172a;
}
.manual-attendance-modal__subtitle {
    margin: 8px 0 20px;
    color: var(--muted);
    font-size: 0.95rem;
}
.manual-attendance-modal__form {
    display: flex;
    flex-direction: column;
    gap: 14px;
    max-width: 420px;
    width: 100%;
    margin: 0 auto;
}
.manual-attendance-modal__label {
    font-weight: 600;
    font-size: 0.9rem;
    color: #334155;
}
.manual-attendance-modal__select,
.manual-attendance-modal__input {
    width: 100%;
    padding: 12px 14px;
    border-radius: var(--radius-sm);
    border: 1px solid #cbd5e1;
    font-size: 1rem;
    box-sizing: border-box;
    background: #fff;
}
.manual-attendance-modal__modes {
    border: 1px solid #e2e8f0;
    border-radius: var(--radius-sm);
    padding: 12px 14px;
    margin: 0;
    background: #fff;
}
.manual-attendance-modal__legend {
    font-weight: 600;
    font-size: 0.85rem;
    color: #475569;
    padding: 0 6px;
}
.manual-attendance-modal__radio {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
    cursor: pointer;
    font-size: 0.95rem;
}
.manual-attendance-modal__radio:first-of-type { margin-top: 4px; }
.manual-attendance-modal__status {
    min-height: 1.4em;
    margin: 0;
    font-size: 0.95rem;
}
.manual-attendance-modal__footer {
    margin-top: 8px;
}
.manual-attendance-modal__submit {
    width: 100%;
    min-height: 48px;
    font-weight: 600;
}
</style>

<script>
(function() {
    function pad2(n) { return n < 10 ? '0' + n : '' + n; }
    function localDatetimeValue(d) {
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate())
            + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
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
    function setStatus(el, text, isError) {
        if (!el) return;
        el.textContent = text || '';
        el.style.color = isError ? 'var(--danger)' : 'var(--muted)';
    }
    function firstValidationMessage(errors) {
        if (!errors || typeof errors !== 'object') return '';
        var keys = Object.keys(errors);
        if (!keys.length) return '';
        var arr = errors[keys[0]];
        return Array.isArray(arr) && arr[0] ? arr[0] : '';
    }

    document.addEventListener('DOMContentLoaded', function() {
        var root = document.querySelector('[data-manual-attendance]');
        if (!root) return;
        var csrf = root.getAttribute('data-csrf') || '';
        var storeUrl = root.getAttribute('data-store-url') || '';
        var tbodyUrl = root.getAttribute('data-tbody-url') || '';
        var tbodySel = root.getAttribute('data-tbody-selector') || '';

        var openBtn = root.querySelector('[data-manual-open]');
        var externalOpenBtns = document.querySelectorAll('[data-face-open-manual]');
        var modal = root.querySelector('[data-manual-modal]');
        var backdrop = root.querySelector('[data-manual-backdrop]');
        var closeBtn = root.querySelector('[data-manual-close]');
        var form = root.querySelector('[data-manual-form]');
        var modeInputs = root.querySelectorAll('[data-manual-mode]');
        var rowEntry = root.querySelector('[data-manual-row-entry]');
        var rowExit = root.querySelector('[data-manual-row-exit]');
        var entryInput = root.querySelector('[data-manual-entry]');
        var exitInput = root.querySelector('[data-manual-exit]');
        var statusEl = root.querySelector('[data-manual-status]');
        var submitBtn = root.querySelector('[data-manual-submit]');

        function syncModeVisibility() {
            var mode = 'pair';
            modeInputs.forEach(function(inp) {
                if (inp.checked) mode = inp.value;
            });
            if (rowEntry) rowEntry.hidden = mode === 'exit_only';
            if (rowExit) rowExit.hidden = mode === 'entry_only';
            if (entryInput) entryInput.required = mode === 'pair' || mode === 'entry_only';
            if (exitInput) exitInput.required = mode === 'pair' || mode === 'exit_only';
        }
        modeInputs.forEach(function(inp) {
            inp.addEventListener('change', syncModeVisibility);
        });
        syncModeVisibility();

        function fillDefaultTimes() {
            var now = new Date();
            if (entryInput) entryInput.value = localDatetimeValue(now);
            if (exitInput) {
                var later = new Date(now.getTime() + 8 * 60 * 60 * 1000);
                exitInput.value = localDatetimeValue(later);
            }
        }

        function openModal() {
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            fillDefaultTimes();
            setStatus(statusEl, '');
            syncModeVisibility();
        }
        function closeModal() {
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            setStatus(statusEl, '');
        }

        if (openBtn) openBtn.addEventListener('click', openModal);
        externalOpenBtns.forEach(function(btn) {
            btn.addEventListener('click', openModal);
        });
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (backdrop) backdrop.addEventListener('click', closeModal);

        if (form) {
            form.addEventListener('submit', function(ev) {
                ev.preventDefault();
                if (!storeUrl || submitBtn && submitBtn.disabled) return;
                var fd = new FormData(form);
                var recordMode = fd.get('record_mode') || 'pair';
                var employeeId = fd.get('employee_id');
                var body = {
                    record_mode: recordMode,
                    employee_id: employeeId ? parseInt(employeeId, 10) : null,
                    entry_at: (recordMode === 'exit_only') ? null : (fd.get('entry_at') || null),
                    exit_at: (recordMode === 'entry_only') ? null : (fd.get('exit_at') || null)
                };
                if (!body.employee_id) {
                    setStatus(statusEl, 'Hodimni tanlang.', true);
                    return;
                }
                if (submitBtn) submitBtn.disabled = true;
                setStatus(statusEl, 'Saqlanmoqda…', false);
                fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(body)
                }).then(function(r) {
                    return r.json().then(function(data) {
                        return { ok: r.ok, status: r.status, data: data };
                    });
                }).then(function(res) {
                    var data = res.data || {};
                    if (res.ok && data.ok) {
                        setStatus(statusEl, data.message || 'Saqlandi.', false);
                        return refreshAttendanceTbody(tbodyUrl, tbodySel).then(function() {
                            closeModal();
                            if (data.extra_pay && window.HdrExtraPay && typeof window.HdrExtraPay.showSettlement === 'function') {
                                window.HdrExtraPay.showSettlement(data.extra_pay);
                            }
                        });
                    }
                    var msg = data.message || firstValidationMessage(data.errors) || (res.status === 422 ? 'Ma’lumotlar noto‘g‘ri.' : 'Xatolik yuz berdi.');
                    setStatus(statusEl, msg, true);
                }).catch(function() {
                    setStatus(statusEl, 'Tarmoq yoki server xatosi.', true);
                }).finally(function() {
                    if (submitBtn) submitBtn.disabled = false;
                });
            });
        }
    });
})();
</script>
