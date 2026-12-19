@php
    $eligibleUrl = $eligibleUrl ?? route('attendance.extra-pay.eligible');
    $startUrl = $startUrl ?? route('attendance.extra-pay.start');
    $settleUrlTemplate = $settleUrlTemplate ?? url('attendance/extra-pay/__ID__/settle');
    $attendanceTbodyRefreshUrl = $attendanceTbodyRefreshUrl ?? route('dashboard.attendance.tbody');
@endphp

<div
    class="extra-pay-wrap"
    data-extra-pay
    data-csrf="{{ csrf_token() }}"
    data-eligible-url="{{ $eligibleUrl }}"
    data-start-url="{{ $startUrl }}"
    data-settle-url="{{ $settleUrlTemplate }}"
    data-tbody-url="{{ $attendanceTbodyRefreshUrl }}"
    data-tbody-selector="#dashboard-attendance-tbody"
>
    <div class="extra-pay-modal" data-extra-pay-modal hidden aria-hidden="true">
        <div class="extra-pay-modal__backdrop" data-extra-pay-backdrop></div>
        <div class="extra-pay-modal__panel" role="dialog" aria-modal="true" aria-labelledby="extra-pay-title">
            <button type="button" class="extra-pay-modal__close" data-extra-pay-close aria-label="Yopish">&times;</button>
            <h2 id="extra-pay-title" class="extra-pay-modal__title">Qo‘shimcha haq</h2>
            <p class="extra-pay-modal__subtitle">Faqat ish vaqti tugagach chiqqan hodimlar. Kirish yoziladi, chiqishda summa chiqadi.</p>

            <form class="extra-pay-modal__form" data-extra-pay-form>
                <label class="extra-pay-modal__label" for="extra-pay-employee">Hodim</label>
                <select id="extra-pay-employee" class="extra-pay-modal__select" data-extra-pay-employee required>
                    <option value="">— Tanlang —</option>
                </select>

                <label class="extra-pay-modal__label" for="extra-pay-start">Boshlanish vaqti</label>
                <input type="datetime-local" id="extra-pay-start" class="extra-pay-modal__input" data-extra-pay-start required step="60">

                <label class="extra-pay-modal__label" for="extra-pay-rate">Soatbay summa (so‘m)</label>
                <input type="text" id="extra-pay-rate" class="extra-pay-modal__input" data-extra-pay-rate inputmode="numeric" placeholder="30 000" required>

                <p class="extra-pay-modal__status" data-extra-pay-status role="status"></p>

                <button type="submit" class="btn btn-primary extra-pay-modal__submit" data-extra-pay-submit>Kirishni yozish</button>
            </form>
        </div>
    </div>

    <div class="extra-pay-modal extra-pay-modal--settle" data-extra-pay-settle hidden aria-hidden="true">
        <div class="extra-pay-modal__backdrop"></div>
        <div class="extra-pay-modal__panel" role="dialog" aria-modal="true" aria-labelledby="extra-pay-settle-title">
            <h2 id="extra-pay-settle-title" class="extra-pay-modal__title">Qo‘shimcha haq</h2>
            <p class="extra-pay-modal__subtitle" data-extra-pay-settle-name></p>
            <p class="extra-pay-modal__amount" data-extra-pay-settle-amount>0 so‘m</p>
            <p class="extra-pay-modal__meta" data-extra-pay-settle-meta></p>
            <p class="extra-pay-modal__status" data-extra-pay-settle-status role="status"></p>
            <div class="extra-pay-modal__actions">
                <button type="button" class="btn btn-secondary extra-pay-modal__choice" data-extra-pay-cash>Pulni olish</button>
                <button type="button" class="btn btn-primary extra-pay-modal__choice" data-extra-pay-monthly>Oylikka qo‘shish</button>
            </div>
        </div>
    </div>
</div>

<style>
.extra-pay-modal[hidden] { display: none !important; }
.extra-pay-modal {
    position: fixed;
    inset: 0;
    z-index: 10002;
    display: flex;
    align-items: stretch;
    justify-content: center;
}
.extra-pay-modal__backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.9);
}
.extra-pay-modal__panel {
    position: relative;
    z-index: 1;
    width: 100%;
    height: 100%;
    overflow: auto;
    background: #f8fafc;
    padding: 22px 18px 32px;
    box-sizing: border-box;
}
.extra-pay-modal__close {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 44px;
    height: 44px;
    border: none;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.08);
    color: #0f172a;
    font-size: 1.5rem;
    cursor: pointer;
}
.extra-pay-modal__title {
    margin: 8px 48px 0 0;
    font-size: 1.35rem;
    color: #0f172a;
}
.extra-pay-modal__subtitle,
.extra-pay-modal__meta {
    color: var(--muted);
    font-size: 0.95rem;
}
.extra-pay-modal__form {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-width: 420px;
    width: 100%;
    margin: 18px auto 0;
}
.extra-pay-modal__label {
    font-weight: 600;
    font-size: 0.9rem;
    color: #334155;
}
.extra-pay-modal__select,
.extra-pay-modal__input {
    width: 100%;
    padding: 12px 14px;
    border-radius: var(--radius-sm);
    border: 1px solid #cbd5e1;
    font-size: 1rem;
    box-sizing: border-box;
    background: #fff;
}
.extra-pay-modal__status { min-height: 1.4em; margin: 0; }
.extra-pay-modal__submit,
.extra-pay-modal__choice {
    width: 100%;
    min-height: 48px;
    font-weight: 700;
}
.extra-pay-modal__amount {
    margin: 24px 0 8px;
    font-size: 2rem;
    font-weight: 800;
    color: #0f172a;
    text-align: center;
}
.extra-pay-modal__actions {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-width: 420px;
    margin: 24px auto 0;
}
.extra-pay-modal--settle .extra-pay-modal__panel {
    display: flex;
    flex-direction: column;
    justify-content: center;
}
</style>

<script>
(function() {
    function pad2(n) { return n < 10 ? '0' + n : '' + n; }
    function localDatetimeValue(d) {
        return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate())
            + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes());
    }
    function formatSum(n) {
        var v = Math.round(Number(n) || 0);
        return String(v).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    function refreshTbody(url, selector) {
        if (!url || !selector) return Promise.resolve();
        return fetch(url, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.text(); })
            .then(function(html) {
                var el = document.querySelector(selector);
                if (el) el.innerHTML = html;
            }).catch(function() {});
    }

    document.addEventListener('DOMContentLoaded', function() {
        var root = document.querySelector('[data-extra-pay]');
        if (!root) return;
        var csrf = root.getAttribute('data-csrf') || '';
        var eligibleUrl = root.getAttribute('data-eligible-url') || '';
        var startUrl = root.getAttribute('data-start-url') || '';
        var settleTpl = root.getAttribute('data-settle-url') || '';
        var tbodyUrl = root.getAttribute('data-tbody-url') || '';
        var tbodySel = root.getAttribute('data-tbody-selector') || '';

        var modal = root.querySelector('[data-extra-pay-modal]');
        var settleModal = root.querySelector('[data-extra-pay-settle]');
        var form = root.querySelector('[data-extra-pay-form]');
        var employeeSel = root.querySelector('[data-extra-pay-employee]');
        var startInput = root.querySelector('[data-extra-pay-start]');
        var rateInput = root.querySelector('[data-extra-pay-rate]');
        var statusEl = root.querySelector('[data-extra-pay-status]');
        var submitBtn = root.querySelector('[data-extra-pay-submit]');
        var settleName = root.querySelector('[data-extra-pay-settle-name]');
        var settleAmount = root.querySelector('[data-extra-pay-settle-amount]');
        var settleMeta = root.querySelector('[data-extra-pay-settle-meta]');
        var settleStatus = root.querySelector('[data-extra-pay-settle-status]');
        var cashBtn = root.querySelector('[data-extra-pay-cash]');
        var monthlyBtn = root.querySelector('[data-extra-pay-monthly]');
        var pendingSession = null;

        function setStatus(el, text, isError) {
            if (!el) return;
            el.textContent = text || '';
            el.style.color = isError ? 'var(--danger)' : 'var(--muted)';
        }
        function openStart() {
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            if (startInput) startInput.value = localDatetimeValue(new Date());
            setStatus(statusEl, 'Hodimlar yuklanmoqda…', false);
            fetch(eligibleUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var list = (data && data.employees) || [];
                    employeeSel.innerHTML = '<option value="">— Tanlang —</option>';
                    list.forEach(function(emp) {
                        var opt = document.createElement('option');
                        opt.value = emp.id;
                        opt.textContent = emp.full_name;
                        employeeSel.appendChild(opt);
                    });
                    if (!list.length) {
                        setStatus(statusEl, 'Hozir qo‘shimcha haq yozish mumkin bo‘lgan hodim yo‘q. Ish tugab, chiqqan bo‘lishi kerak.', true);
                    } else {
                        setStatus(statusEl, '', false);
                    }
                    var pending = (data && data.pending) || [];
                    if (pending.length) {
                        closeStart();
                        showSettlement(pending[0]);
                    }
                })
                .catch(function() { setStatus(statusEl, 'Hodimlar yuklanmadi.', true); });
        }
        function closeStart() {
            modal.hidden = true;
            modal.setAttribute('aria-hidden', 'true');
            if (settleModal.hidden) document.body.style.overflow = '';
        }
        function showSettlement(session) {
            pendingSession = session;
            settleModal.hidden = false;
            settleModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            if (settleName) settleName.textContent = session.employee_name || '';
            if (settleAmount) settleAmount.textContent = formatSum(session.amount) + ' so‘m';
            if (settleMeta) {
                settleMeta.textContent = (session.worked_minutes || 0) + ' daqiqa · chiqish ' + (session.exit_time || '');
            }
            setStatus(settleStatus, 'Pulni olish yoki oylikka qo‘shishni tanlang.', false);
        }
        function closeSettlement() {
            settleModal.hidden = true;
            settleModal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            pendingSession = null;
        }
        function settle(choice) {
            if (!pendingSession || !pendingSession.id) return;
            var url = settleTpl.replace('__ID__', String(pendingSession.id));
            cashBtn.disabled = true;
            monthlyBtn.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ choice: choice })
            }).then(function(r) { return r.json().then(function(data) { return { ok: r.ok, data: data }; }); })
            .then(function(res) {
                if (res.ok && res.data && res.data.ok) {
                    return refreshTbody(tbodyUrl, tbodySel).then(function() { closeSettlement(); });
                }
                setStatus(settleStatus, (res.data && res.data.message) || 'Saqlanmadi.', true);
            }).catch(function() {
                setStatus(settleStatus, 'Tarmoq xatosi.', true);
            }).finally(function() {
                cashBtn.disabled = false;
                monthlyBtn.disabled = false;
            });
        }

        document.querySelectorAll('[data-extra-pay-open]').forEach(function(btn) {
            btn.addEventListener('click', openStart);
        });
        root.querySelector('[data-extra-pay-close]').addEventListener('click', closeStart);
        root.querySelector('[data-extra-pay-backdrop]').addEventListener('click', closeStart);
        if (cashBtn) cashBtn.addEventListener('click', function() { settle('cash'); });
        if (monthlyBtn) monthlyBtn.addEventListener('click', function() { settle('monthly'); });

        if (rateInput) {
            rateInput.addEventListener('input', function() {
                var digits = String(rateInput.value || '').replace(/\D/g, '');
                rateInput.value = digits ? formatSum(digits) : '';
            });
        }

        if (form) {
            form.addEventListener('submit', function(ev) {
                ev.preventDefault();
                var employeeId = employeeSel.value ? parseInt(employeeSel.value, 10) : 0;
                var startedAt = startInput.value;
                var rate = String(rateInput.value || '').replace(/\s/g, '');
                if (!employeeId) { setStatus(statusEl, 'Hodimni tanlang.', true); return; }
                submitBtn.disabled = true;
                setStatus(statusEl, 'Saqlanmoqda…', false);
                fetch(startUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        employee_id: employeeId,
                        started_at: startedAt,
                        hourly_rate: rate
                    })
                }).then(function(r) { return r.json().then(function(data) { return { ok: r.ok, data: data }; }); })
                .then(function(res) {
                    if (res.ok && res.data && res.data.ok) {
                        setStatus(statusEl, res.data.message || 'Kirish yozildi.', false);
                        return refreshTbody(tbodyUrl, tbodySel).then(function() { closeStart(); });
                    }
                    setStatus(statusEl, (res.data && res.data.message) || 'Saqlanmadi.', true);
                }).catch(function() {
                    setStatus(statusEl, 'Tarmoq xatosi.', true);
                }).finally(function() {
                    submitBtn.disabled = false;
                });
            });
        }

        window.HdrExtraPay = { showSettlement: showSettlement };
    });
})();
</script>
