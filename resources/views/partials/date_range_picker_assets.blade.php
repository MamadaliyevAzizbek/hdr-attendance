<style>
    .rf { margin-bottom: 20px; padding: 16px; }
    .rf-row {
        display: grid;
        grid-template-columns: {{ $rfColumns ?? 'minmax(280px, 1fr)' }};
        gap: 12px;
        align-items: end;
    }
    .rf .form-group { margin: 0; }
    .rf .form-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-secondary);
    }
    .rf .form-group input,
    .rf .form-group select {
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
    }
    .rf-range-wrap { position: relative; z-index: 30; }
    .rf .form-group { overflow: visible; }
    .card.rf { overflow: visible; }
    .rf-range-display {
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
        border: 1px solid var(--border-strong);
        border-radius: var(--radius-sm);
        background: #fff;
        font: inherit;
        text-align: left;
        cursor: pointer;
        color: var(--text);
    }
    .rf-range-display:hover { border-color: var(--accent); }
    .rf-picker {
        display: none;
        position: absolute;
        z-index: 50;
        top: calc(100% + 8px);
        left: 0;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
        overflow: hidden;
        min-width: min(720px, 92vw);
    }
    .rf-picker.is-open { display: grid; grid-template-columns: 1fr 170px; }
    .rf-cal-wrap { padding: 14px 16px 16px; }
    .rf-cal-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
    }
    .rf-cal-nav button {
        width: 34px;
        height: 34px;
        border: 0;
        background: transparent;
        color: #2563eb;
        font-size: 1.25rem;
        cursor: pointer;
        border-radius: 8px;
    }
    .rf-cal-nav button:hover { background: #eff6ff; }
    .rf-cal-titles {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
        flex: 1;
        text-align: center;
        font-weight: 700;
        color: var(--text);
    }
    .rf-cals {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
    }
    .rf-cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
        text-align: center;
    }
    .rf-cal-grid .dow {
        font-size: 0.72rem;
        color: var(--muted);
        padding: 4px 0 8px;
        font-weight: 600;
    }
    .rf-cal-grid .day {
        appearance: none;
        border: 0;
        background: transparent;
        min-height: 34px;
        border-radius: 8px;
        font: inherit;
        font-size: 0.9rem;
        cursor: pointer;
        color: var(--text);
    }
    .rf-cal-grid .day:hover:not(:disabled) { background: #eff6ff; }
    .rf-cal-grid .day:disabled { color: #cbd5e1; cursor: default; }
    .rf-cal-grid .day.in-range { background: #dbeafe; }
    .rf-cal-grid .day.is-start,
    .rf-cal-grid .day.is-end {
        background: #2563eb;
        color: #fff;
        font-weight: 700;
    }
    .rf-side {
        border-left: 1px solid var(--border);
        padding: 12px 12px 14px;
        display: flex;
        flex-direction: column;
        gap: 4px;
        background: #fafafa;
    }
    .rf-side-top {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 4px;
    }
    .rf-side-close {
        border: 0;
        background: transparent;
        font-size: 1.2rem;
        line-height: 1;
        cursor: pointer;
        color: var(--muted);
        padding: 4px 6px;
    }
    .rf-preset {
        appearance: none;
        border: 0;
        background: transparent;
        text-align: left;
        padding: 9px 10px;
        border-radius: 8px;
        font: inherit;
        font-size: 0.9rem;
        color: var(--text);
        cursor: pointer;
    }
    .rf-preset:hover { background: #eef2ff; }
    .rf-preset.is-active { background: #dbeafe; color: #1d4ed8; font-weight: 600; }
    .rf-apply {
        margin-top: auto;
        width: 100%;
        border: 0;
        border-radius: 8px;
        padding: 10px 12px;
        background: #e2e8f0;
        color: var(--text);
        font: inherit;
        font-weight: 600;
        cursor: pointer;
    }
    .rf-apply:hover { background: #cbd5e1; }
    .report-head {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: space-between;
        margin: 4px 0 12px;
    }
    .report-head h2 { margin: 0; font-size: 1.05rem; }
    .report-head__meta { color: var(--muted); font-size: 0.88rem; }
    @media (max-width: 900px) {
        .rf-row { grid-template-columns: 1fr; }
        .rf-picker.is-open { grid-template-columns: 1fr; min-width: min(420px, 94vw); }
        .rf-cals, .rf-cal-titles { grid-template-columns: 1fr; }
        .rf-cal-titles span:last-child { display: none; }
        .rf-cals .rf-cal:last-child { display: none; }
        .rf-side { border-left: 0; border-top: 1px solid var(--border); }
    }
</style>
