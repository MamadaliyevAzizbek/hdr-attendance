@php
    $df = $dateFrom->format('Y-m-d');
    $dt = $dateTo->format('Y-m-d');
    $displayRange = $dateFrom->format('d.m.Y').' - '.$dateTo->format('d.m.Y');
@endphp
<div class="form-group">
    <label>Sana oralig‘i</label>
    <div class="rf-range-wrap">
        <button type="button" class="rf-range-display" id="range-display">{{ $displayRange }}</button>
        <div class="rf-picker" id="range-picker" aria-hidden="true">
            <div class="rf-cal-wrap">
                <div class="rf-cal-nav">
                    <button type="button" id="cal-prev" aria-label="Oldingi">‹</button>
                    <div class="rf-cal-titles">
                        <span id="cal-title-left"></span>
                        <span id="cal-title-right"></span>
                    </div>
                    <button type="button" id="cal-next" aria-label="Keyingi">›</button>
                </div>
                <div class="rf-cals">
                    <div class="rf-cal" id="cal-left"></div>
                    <div class="rf-cal" id="cal-right"></div>
                </div>
            </div>
            <div class="rf-side">
                <div class="rf-side-top">
                    <button type="button" class="rf-side-close" id="picker-close" aria-label="Yopish">×</button>
                </div>
                <button type="button" class="rf-preset" data-preset="today">Bugun</button>
                <button type="button" class="rf-preset" data-preset="this_month">Bu oy</button>
                <button type="button" class="rf-preset" data-preset="last_month">Oxirgi oy</button>
                <button type="button" class="rf-preset" data-preset="last_7">Oxirgi 7 kun</button>
                <button type="button" class="rf-preset" data-preset="last_30">Oxirgi 30 kun</button>
                <button type="button" class="rf-apply" id="picker-apply">Qo‘llash</button>
            </div>
        </div>
    </div>
</div>
<input type="hidden" name="date_from" id="date_from" value="{{ $df }}">
<input type="hidden" name="date_to" id="date_to" value="{{ $dt }}">
