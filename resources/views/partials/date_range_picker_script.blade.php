<script>
(function () {
    var MONTHS = ['Yanvar','Fevral','Mart','Aprel','May','Iyun','Iyul','Avgust','Sentabr','Oktabr','Noyabr','Dekabr'];
    var DOW = ['Yak','Dush','Sesh','Chor','Pay','Jum','Shan'];
    var formId = @json($formId ?? 'report-filter-form');

    var fromInput = document.getElementById('date_from');
    var toInput = document.getElementById('date_to');
    var display = document.getElementById('range-display');
    var picker = document.getElementById('range-picker');
    var leftEl = document.getElementById('cal-left');
    var rightEl = document.getElementById('cal-right');
    var titleLeft = document.getElementById('cal-title-left');
    var titleRight = document.getElementById('cal-title-right');
    if (!fromInput || !toInput || !display || !picker || !leftEl || !rightEl) return;

    var draftFrom = fromInput.value;
    var draftTo = toInput.value;
    var picking = 'from';
    var view = startOfMonth(parseYmd(draftFrom) || new Date());
    var ignoreOutsideUntil = 0;

    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function toYmd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function parseYmd(s) {
        if (!s) return null;
        var p = String(s).split('-');
        if (p.length !== 3) return null;
        var d = new Date(+p[0], +p[1] - 1, +p[2]);
        return isNaN(d.getTime()) ? null : d;
    }
    function startOfMonth(d) { return new Date(d.getFullYear(), d.getMonth(), 1); }
    function addMonths(d, n) { return new Date(d.getFullYear(), d.getMonth() + n, 1); }
    function fmtDisplay(a, b) {
        function f(d) { return pad(d.getDate()) + '.' + pad(d.getMonth() + 1) + '.' + d.getFullYear(); }
        var x = parseYmd(a), y = parseYmd(b);
        if (x && y) return f(x) + ' - ' + f(y);
        if (x) return f(x) + ' - ...';
        return '-';
    }
    function sameDay(a, b) {
        return !!(a && b
            && a.getFullYear() === b.getFullYear()
            && a.getMonth() === b.getMonth()
            && a.getDate() === b.getDate());
    }
    function dayTime(d) {
        return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    }
    function between(d, a, b) {
        if (!a || !b) return false;
        var t = dayTime(d), x = dayTime(a), y = dayTime(b);
        return t >= Math.min(x, y) && t <= Math.max(x, y);
    }

    function renderMonth(container, monthDate) {
        var y = monthDate.getFullYear(), m = monthDate.getMonth();
        var startDow = new Date(y, m, 1).getDay();
        var daysInMonth = new Date(y, m + 1, 0).getDate();
        var fromD = parseYmd(draftFrom);
        var toD = parseYmd(draftTo);
        var html = '<div class="rf-cal-grid">';
        DOW.forEach(function (d) { html += '<div class="dow">' + d + '</div>'; });
        for (var i = 0; i < startDow; i++) {
            html += '<button type="button" class="day" disabled tabindex="-1"></button>';
        }
        for (var day = 1; day <= daysInMonth; day++) {
            var cur = new Date(y, m, day);
            var ymd = toYmd(cur);
            var cls = 'day';
            if (fromD && sameDay(cur, fromD)) cls += ' is-start';
            if (toD && sameDay(cur, toD)) cls += ' is-end';
            if (fromD && toD
                && between(cur, fromD, toD)
                && !sameDay(cur, fromD)
                && !sameDay(cur, toD)) {
                cls += ' in-range';
            }
            html += '<button type="button" class="' + cls + '" data-date="' + ymd + '">' + day + '</button>';
        }
        html += '</div>';
        container.innerHTML = html;
    }

    function render() {
        var left = view;
        var right = addMonths(view, 1);
        titleLeft.textContent = MONTHS[left.getMonth()] + ' ' + left.getFullYear();
        titleRight.textContent = MONTHS[right.getMonth()] + ' ' + right.getFullYear();
        renderMonth(leftEl, left);
        renderMonth(rightEl, right);
        display.textContent = fmtDisplay(draftFrom, draftTo);
    }

    function pickDate(ymd) {
        if (picking === 'from' || !draftFrom || (draftFrom && draftTo)) {
            draftFrom = ymd;
            draftTo = '';
            picking = 'to';
        } else {
            if (ymd < draftFrom) {
                draftTo = draftFrom;
                draftFrom = ymd;
            } else {
                draftTo = ymd;
            }
            picking = 'from';
        }
        render();
    }

    function setRange(from, to, preset) {
        draftFrom = toYmd(from);
        draftTo = toYmd(to);
        picking = 'from';
        view = startOfMonth(from);
        document.querySelectorAll('.rf-preset').forEach(function (el) {
            el.classList.toggle('is-active', el.getAttribute('data-preset') === preset);
        });
        render();
    }

    function openPicker() {
        ignoreOutsideUntil = Date.now() + 250;
        picker.classList.add('is-open');
        picker.setAttribute('aria-hidden', 'false');
        draftFrom = fromInput.value;
        draftTo = toInput.value;
        picking = 'from';
        view = startOfMonth(parseYmd(draftFrom) || new Date());
        render();
    }

    function closePicker() {
        picker.classList.remove('is-open');
        picker.setAttribute('aria-hidden', 'true');
    }

    function isInsidePicker(target) {
        if (!target || !target.closest) return false;
        return !!(target.closest('#range-picker') || target.closest('#range-display'));
    }

    display.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (picker.classList.contains('is-open')) closePicker();
        else openPicker();
    });

    // Kun tanlash: qayta chizishdan oldin bubble yopib qolmasin
    picker.addEventListener('click', function (e) {
        e.stopPropagation();
        var dayBtn = e.target.closest('.day[data-date]');
        if (dayBtn) {
            pickDate(dayBtn.getAttribute('data-date'));
            return;
        }
        var preset = e.target.closest('.rf-preset');
        if (preset) {
            var now = new Date();
            now.setHours(0, 0, 0, 0);
            var from = new Date(now);
            var to = new Date(now);
            var key = preset.getAttribute('data-preset');
            if (key === 'this_month') {
                from = new Date(now.getFullYear(), now.getMonth(), 1);
                to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            } else if (key === 'last_month') {
                from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                to = new Date(now.getFullYear(), now.getMonth(), 0);
            } else if (key === 'last_7') {
                from = new Date(now);
                from.setDate(from.getDate() - 6);
            } else if (key === 'last_30') {
                from = new Date(now);
                from.setDate(from.getDate() - 29);
            }
            setRange(from, to, key);
            return;
        }
        if (e.target.closest('#cal-prev')) {
            view = addMonths(view, -1);
            render();
            return;
        }
        if (e.target.closest('#cal-next')) {
            view = addMonths(view, 1);
            render();
            return;
        }
        if (e.target.closest('#picker-close')) {
            closePicker();
            return;
        }
        if (e.target.closest('#picker-apply')) {
            if (!draftFrom || !draftTo) return;
            fromInput.value = draftFrom;
            toInput.value = draftTo;
            display.textContent = fmtDisplay(draftFrom, draftTo);
            closePicker();
            var form = document.getElementById(formId);
            if (form) form.submit();
        }
    });

    document.addEventListener('click', function (e) {
        if (!picker.classList.contains('is-open')) return;
        if (Date.now() < ignoreOutsideUntil) return;
        if (isInsidePicker(e.target)) return;
        closePicker();
    });
})();
</script>
