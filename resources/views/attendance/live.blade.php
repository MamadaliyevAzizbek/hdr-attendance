@extends('layouts.app')

@section('title', 'Live davomat')

@section('content')
<h1 class="page-title">Live davomat</h1>
<p class="page-subtitle">Har 10 soniyada avtomatik yangilanadi. Oxirgi yangilanish: <span id="updated-at">—</span></p>

<div class="card" style="margin-bottom: 20px;">
    <h2>Hozir ishda</h2>
    <div id="now-in">
        <p style="color: var(--muted);">Yuklanmoqda...</p>
    </div>
</div>

<div class="card">
    <h2>So'nggi harakatlar (kirish / chiqish)</h2>
    <div id="recent">
        <p style="color: var(--muted);">Yuklanmoqda...</p>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const url = '{{ route("attendance.live.data") }}';
    const csrf = '{{ csrf_token() }}';

    function formatRow(r) {
        const typeClass = r.event_type === 'entry' ? 'badge-success' : 'badge-info';
        const typeLabel = r.event_type === 'entry' ? 'Kirish' : 'Chiqish';
        return '<tr><td>' + r.employee_name + '</td><td>' + r.employee_code + '</td><td>' + r.event_time + '</td><td><span class="badge ' + typeClass + '">' + typeLabel + '</span></td></tr>';
    }

    function render(data) {
        document.getElementById('updated-at').textContent = data.updated_at || '—';

        const nowIn = document.getElementById('now-in');
        if (data.now_in && data.now_in.length) {
            nowIn.innerHTML = '<div class="table-responsive"><table><thead><tr><th>Hodim</th><th>Kod</th><th>Kirish vaqti</th></tr></thead><tbody>' +
                data.now_in.map(function(e) {
                    return '<tr><td>' + (e.full_name || '-') + '</td><td>' + (e.employee_code || '-') + '</td><td>' + (e.entered_at || '-') + '</td></tr>';
                }).join('') + '</tbody></table></div>';
        } else {
            nowIn.innerHTML = '<p style="color: var(--muted);">Hozir hech kim ishda emas.</p>';
        }

        const recent = document.getElementById('recent');
        if (data.recent && data.recent.length) {
            recent.innerHTML = '<div class="table-responsive"><table><thead><tr><th>Hodim</th><th>Kod</th><th>Vaqt</th><th>Tur</th></tr></thead><tbody>' +
                data.recent.map(formatRow).join('') + '</tbody></table></div>';
        } else {
            recent.innerHTML = '<p style="color: var(--muted);">Harakatlar yo\'q.</p>';
        }
    }

    function fetchData() {
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(res) { return res.json(); })
            .then(render)
            .catch(function() {
                document.getElementById('updated-at').textContent = 'Xato';
            });
    }

    fetchData();
    setInterval(fetchData, 10000);
})();
</script>
@endpush
@endsection
