@extends('layouts.app')

@section('title', 'Sozlamalar')

@section('content')
<h1 class="page-title">Sozlamalar</h1>
<p class="page-subtitle">Kirish ma’lumotlari va davomat lokatsiyasi</p>

@php
    $latVal = old('geofence_latitude', $appSettings->geofence_latitude);
    $lngVal = old('geofence_longitude', $appSettings->geofence_longitude);
    $latVal = $latVal !== null && $latVal !== '' ? number_format((float) $latVal, 7, '.', '') : '';
    $lngVal = $lngVal !== null && $lngVal !== '' ? number_format((float) $lngVal, 7, '.', '') : '';
@endphp

<form action="{{ route('settings.update') }}" method="post" id="settings-form" autocomplete="off">
    @csrf
    @method('PUT')

    <div class="card" style="max-width: 500px;">
        <h2>Kirish ma’lumotlari</h2>

        <div class="form-group">
            <label for="login">Login *</label>
            <input id="login" type="text" name="login" value="{{ old('login', $user->email) }}" required autocomplete="off">
            @error('login')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
        </div>

        <div class="form-group">
            <label for="password">Parol</label>
            <input id="password" type="password" name="password" autocomplete="new-password" placeholder="O‘zgartirish uchun yangi parol yozing">
            @error('password')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 4px;">Bo‘sh qoldirsangiz, parol o‘zgarmaydi.</p>
        </div>
    </div>

    <div class="card" style="max-width: 720px;">
        <h2>Davomat lokatsiyasi</h2>
        <p style="color: var(--muted); font-size: 0.9rem; margin-top: 0;">
            Belgilangan nuqta atrofidagi radius ichida bo‘lmagan hodimlar kamera orqali kirish/chiqish qila olmaydi.
        </p>

        <div class="form-group">
            <label>
                <input type="hidden" name="geofence_enabled" value="0">
                <input type="checkbox" name="geofence_enabled" value="1" {{ (string) old('geofence_enabled', $appSettings->geofence_enabled ? '1' : '0') === '1' ? 'checked' : '' }}>
                Lokatsiya cheklovini yoqish
            </label>
        </div>

        <div class="form-group">
            <label>Xaritada joylashuvni belgilang</label>
            <div id="geofence-map" style="height: 320px; width: 100%; border-radius: var(--radius-sm); border: 1px solid var(--border); overflow: hidden; background: #e2e8f0;"></div>
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;">Xaritani bosing yoki markerni sudrab qo‘ying. GPS uchun tugmani bosing.</p>
            <div class="flex" style="margin-top: 10px; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn btn-secondary" id="geofence-use-my-location">Joylashuvga ruxsat berish / joriy joy</button>
            </div>
            <p id="geofence-gps-status" style="color: var(--muted); font-size: 0.85rem; margin-top: 8px;"></p>
            @error('geofence_latitude')<div style="color: var(--danger); font-size: 0.85rem; margin-top: 8px;">{{ $message }}</div>@enderror
            @error('geofence_longitude')<div style="color: var(--danger); font-size: 0.85rem; margin-top: 8px;">{{ $message }}</div>@enderror
        </div>

        <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
            <div>
                <label for="geofence_latitude">Kenglik (lat)</label>
                <input id="geofence_latitude" type="text" inputmode="decimal" name="geofence_latitude" value="{{ $latVal }}">
            </div>
            <div>
                <label for="geofence_longitude">Uzunlik (lng)</label>
                <input id="geofence_longitude" type="text" inputmode="decimal" name="geofence_longitude" value="{{ $lngVal }}">
            </div>
        </div>

        <div class="form-group">
            <label for="geofence_radius_meters">Radius (metr) *</label>
            <input id="geofence_radius_meters" type="number" min="10" max="50000" name="geofence_radius_meters"
                   value="{{ old('geofence_radius_meters', $appSettings->geofence_radius_meters) }}" required>
            @error('geofence_radius_meters')<div style="color: var(--danger); font-size: 0.85rem;">{{ $message }}</div>@enderror
            <p style="color: var(--muted); font-size: 0.85rem; margin-top: 4px;">Masalan: 50–200 m — ofis/binoning atrofi.</p>
        </div>
    </div>

    <div class="flex" style="margin-bottom: 24px;">
        <button type="submit" class="btn btn-primary">Saqlash</button>
    </div>
</form>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    #geofence-map .leaflet-container { font: inherit; }
</style>
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    var latInput = document.getElementById('geofence_latitude');
    var lngInput = document.getElementById('geofence_longitude');
    var radiusInput = document.getElementById('geofence_radius_meters');
    var mapEl = document.getElementById('geofence-map');
    var form = document.getElementById('settings-form');
    var gpsStatus = document.getElementById('geofence-gps-status');
    var marker = null;
    var circle = null;
    var map = null;

    function radiusMeters() {
        var r = parseInt(radiusInput && radiusInput.value, 10);
        return isNaN(r) || r < 10 ? 100 : r;
    }

    function setInputs(newLat, newLng) {
        if (latInput) latInput.value = Number(newLat).toFixed(7);
        if (lngInput) lngInput.value = Number(newLng).toFixed(7);
    }

    function setPoint(newLat, newLng, updateInputs) {
        if (updateInputs !== false) setInputs(newLat, newLng);
        if (!map || typeof L === 'undefined') return;

        if (!marker) {
            marker = L.marker([newLat, newLng], { draggable: true }).addTo(map);
            marker.on('dragend', function () {
                var p = marker.getLatLng();
                setPoint(p.lat, p.lng, true);
            });
        } else {
            marker.setLatLng([newLat, newLng]);
        }
        if (!circle) {
            circle = L.circle([newLat, newLng], {
                radius: radiusMeters(),
                color: '#1e4d7b',
                fillColor: '#3b82f6',
                fillOpacity: 0.2,
                weight: 2
            }).addTo(map);
        } else {
            circle.setLatLng([newLat, newLng]);
            circle.setRadius(radiusMeters());
        }
    }

    function initMap() {
        if (!mapEl || typeof L === 'undefined') {
            if (gpsStatus) {
                gpsStatus.style.color = 'var(--warning)';
                gpsStatus.textContent = 'Xarita yuklanmadi. Lat/lng maydonlarini qo‘lda to‘ldirib saqlashingiz mumkin.';
            }
            return;
        }

        var defaultLat = 41.2995;
        var defaultLng = 69.2401;
        var lat = parseFloat(latInput && latInput.value);
        var lng = parseFloat(lngInput && lngInput.value);
        var hasPoint = !isNaN(lat) && !isNaN(lng);
        if (!hasPoint) {
            lat = defaultLat;
            lng = defaultLng;
        }

        map = L.map(mapEl).setView([lat, lng], hasPoint ? 16 : 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        if (hasPoint) setPoint(lat, lng, false);

        map.on('click', function (e) {
            setPoint(e.latlng.lat, e.latlng.lng, true);
        });

        if (radiusInput) {
            radiusInput.addEventListener('input', function () {
                if (circle) circle.setRadius(radiusMeters());
            });
        }

        function syncFromInputs() {
            var a = parseFloat(latInput.value);
            var b = parseFloat(lngInput.value);
            if (!isNaN(a) && !isNaN(b)) {
                setPoint(a, b, false);
                map.setView([a, b], Math.max(map.getZoom(), 15));
            }
        }
        if (latInput) latInput.addEventListener('change', syncFromInputs);
        if (lngInput) lngInput.addEventListener('change', syncFromInputs);

        setTimeout(function () { map.invalidateSize(); }, 200);
    }

    function askGps() {
        if (!navigator.geolocation) {
            if (gpsStatus) {
                gpsStatus.style.color = 'var(--danger)';
                gpsStatus.textContent = 'Brauzer GPS ni qo‘llab-quvvatlamaydi.';
            }
            return;
        }
        if (gpsStatus) {
            gpsStatus.style.color = 'var(--muted)';
            gpsStatus.textContent = 'Joylashuv ruxsati so‘ralmoqda… Brauzer oynasida «Ruxsat» ni bosing.';
        }
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                setPoint(pos.coords.latitude, pos.coords.longitude, true);
                if (map) map.setView([pos.coords.latitude, pos.coords.longitude], 17);
                if (gpsStatus) {
                    gpsStatus.style.color = 'var(--success)';
                    gpsStatus.textContent = 'GPS ruxsati berildi. Joylashuv xaritada belgilandi — endi «Saqlash» ni bosing.';
                }
            },
            function (err) {
                var msg = 'Joylashuv olinmadi.';
                if (err && err.code === 1) msg = 'Ruxsat rad etildi. Brauzer manzil satridan joylashuvni yoqing.';
                else if (err && err.code === 2) msg = 'GPS signal topilmadi.';
                else if (err && err.code === 3) msg = 'Vaqt tugadi. Qayta bosing.';
                if (gpsStatus) {
                    gpsStatus.style.color = 'var(--danger)';
                    gpsStatus.textContent = msg;
                }
                alert(msg);
            },
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
        );
    }

    var gpsBtn = document.getElementById('geofence-use-my-location');
    if (gpsBtn) gpsBtn.addEventListener('click', askGps);

    if (form) {
        form.addEventListener('submit', function () {
            if (marker) {
                var p = marker.getLatLng();
                setInputs(p.lat, p.lng);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMap);
    } else {
        initMap();
    }
})();
</script>
@endpush
