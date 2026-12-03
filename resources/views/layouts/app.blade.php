<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hodimlar nazorati') — {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f1f5f9;
            --bg-card: #ffffff;
            --border: #e2e8f0;
            --border-strong: #cbd5e1;
            --text: #0f172a;
            --text-secondary: #334155;
            --muted: #64748b;
            --accent: #1e4d7b;
            --accent-hover: #163a5f;
            --accent-soft: #dbeafe;
            --accent-light: rgba(30, 77, 123, 0.12);
            --success: #059669;
            --success-bg: #d1fae5;
            --warning: #d97706;
            --warning-bg: #fef3c7;
            --danger: #dc2626;
            --danger-bg: #fee2e2;
            --info: #0284c7;
            --info-bg: #e0f2fe;
            --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 8px 24px -8px rgba(15, 23, 42, 0.12);
            --radius: 14px;
            --radius-sm: 10px;
            --sidebar-width: 248px;
            --sidebar-bg: #0b1220;
            --sidebar-bg-elevated: #111827;
            --sidebar-text: #f8fafc;
            --sidebar-text-dim: #94a3b8;
            --sidebar-active-bg: rgba(96, 165, 250, 0.14);
            --sidebar-active-text: #93c5fd;
        }
        * { box-sizing: border-box; }
        html {
            -webkit-text-size-adjust: 100%;
            overscroll-behavior-y: none;
        }
        body {
            font-family: 'Manrope', -apple-system, sans-serif;
            background:
                radial-gradient(ellipse 70% 50% at 100% 0%, rgba(30, 77, 123, 0.06), transparent 55%),
                var(--bg);
            color: var(--text);
            margin: 0;
            min-height: 100vh;
            line-height: 1.55;
            font-size: 15px;
        }
        a { color: var(--accent); text-decoration: none; }
        a:hover { color: var(--accent-hover); text-decoration: underline; }

        .sidebar {
            width: var(--sidebar-width);
            background:
                linear-gradient(180deg, #0f172a 0%, var(--sidebar-bg) 48%, #070b14 100%);
            color: var(--sidebar-text);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            height: 100vh;
            height: 100dvh;
            z-index: 100;
            padding: 0;
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(148, 163, 184, 0.08);
            overflow: hidden;
            overscroll-behavior: none;
            transform: translateZ(0);
            -webkit-backface-visibility: hidden;
            backface-visibility: hidden;
        }
        .sidebar .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--sidebar-text);
            padding: 22px 18px 18px;
            margin: 0;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            text-decoration: none;
            flex-shrink: 0;
        }
        .sidebar .brand:hover { color: #fff; text-decoration: none; opacity: 0.95; }
        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(145deg, #3b82f6, #1e4d7b);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 8px 18px -8px rgba(59, 130, 246, 0.7);
        }
        .brand-copy { min-width: 0; }
        .brand-title {
            display: block;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: -0.01em;
            line-height: 1.25;
        }
        .brand-sub {
            display: block;
            margin-top: 2px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--sidebar-active-text);
        }
        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
            padding: 16px 12px;
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--sidebar-text-dim);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 11px 12px;
            border-radius: 10px;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar nav a svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            opacity: 0.85;
        }
        .sidebar nav a:hover {
            color: #fff;
            text-decoration: none;
            background: rgba(255,255,255,0.06);
        }
        .sidebar nav a.active {
            color: var(--sidebar-active-text);
            background: var(--sidebar-active-bg);
        }
        .sidebar nav a.active svg { opacity: 1; }
        .sidebar-foot {
            margin-top: auto;
            padding: 14px 12px 18px;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
            flex-shrink: 0;
        }
        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px 12px;
        }
        .sidebar-avatar {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(148, 163, 184, 0.18);
            color: #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            flex-shrink: 0;
        }
        .sidebar-user-meta { min-width: 0; }
        .sidebar-user-name {
            display: block;
            font-weight: 700;
            font-size: 0.85rem;
            color: #f1f5f9;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-user-role {
            display: block;
            font-size: 0.72rem;
            color: var(--sidebar-text-dim);
            margin-top: 1px;
        }
        .sidebar-foot button {
            display: flex;
            align-items: center;
            gap: 10px;
            width: 100%;
            text-align: left;
            background: none;
            border: none;
            color: var(--sidebar-text-dim);
            font: inherit;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .sidebar-foot button:hover {
            color: #fff;
            background: rgba(255,255,255,0.06);
        }
        .sidebar-foot button svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .main-wrap {
            margin-left: var(--sidebar-width);
            min-width: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }
        .main-wrap .container { max-width: 1180px; margin: 0 auto; padding: 0 28px; width: 100%; }

        main { padding: 28px 0 48px; flex: 1; }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
        }
        .card h2 { margin: 0 0 16px; font-size: 1.1rem; font-weight: 700; color: var(--text); letter-spacing: -0.01em; }

        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 14px 14px; border-bottom: 1px solid var(--border); }
        th {
            color: var(--muted);
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            background: #f8fafc;
        }
        thead th:first-child { border-radius: 8px 0 0 0; }
        thead th:last-child { border-radius: 0 8px 0 0; }
        tbody tr { transition: background 0.12s; }
        tbody tr:hover { background: #f8fafc; }
        tbody tr:last-child td { border-bottom: none; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            transition: background 0.15s, color 0.15s, box-shadow 0.15s, transform 0.12s;
        }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 8px 18px -10px rgba(30, 77, 123, 0.8);
        }
        .btn-primary:hover {
            background: var(--accent-hover);
            text-decoration: none;
            color: #fff;
            box-shadow: var(--shadow-md);
        }
        .btn-secondary {
            background: #fff;
            color: var(--text-secondary);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            background: var(--bg);
            text-decoration: none;
            color: var(--text);
        }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { filter: brightness(1.05); text-decoration: none; color: #fff; }
        .btn-success { background: #0d7d3d; color: #fff; }
        .btn-success:hover { filter: brightness(1.1); text-decoration: none; color: #fff; }
        .btn-linkish {
            background: transparent;
            color: var(--accent);
            border: none;
            box-shadow: none;
            font-weight: 700;
            padding: 8px 4px;
        }
        .btn-linkish:hover {
            color: var(--accent-hover);
            text-decoration: underline;
            background: transparent;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .badge-success { background: var(--success-bg); color: var(--success); }
        .badge-warning { background: var(--warning-bg); color: var(--warning); }
        .badge-info { background: var(--info-bg); color: var(--info); }
        .badge-danger { background: var(--danger-bg); color: var(--danger); }

        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-weight: 600;
        }
        .alert-success { background: var(--success-bg); border: 1px solid #a7f3d0; color: #047857; }
        .alert-warning { background: var(--warning-bg); border: 1px solid #fde68a; color: #b45309; }
        .alert-danger { background: var(--danger-bg); border: 1px solid #fecaca; color: #b91c1c; }

        .flex { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 600;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            max-width: 420px;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--bg-card);
            color: var(--text);
            font-size: 0.95rem;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-light);
        }

        .pagination { display: flex; gap: 6px; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span {
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            font-weight: 600;
        }
        .pagination a:hover { background: var(--bg); color: var(--accent); text-decoration: none; }
        .pagination .current { background: var(--accent); border-color: var(--accent); color: #fff; }

        .page-title { margin: 0 0 6px; font-size: 1.65rem; font-weight: 800; color: var(--text); letter-spacing: -0.03em; }
        .page-subtitle { color: var(--muted); font-size: 0.95rem; margin: 0 0 24px; }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 18px 16px;
            min-width: 200px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }
        .stat-card .label { color: var(--muted); font-size: 0.82rem; font-weight: 600; margin-bottom: 8px; }
        .stat-card .value { font-size: 1.7rem; font-weight: 800; color: var(--text); letter-spacing: -0.03em; line-height: 1.15; }
        .stat-card .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }
        .stat-card .stat-icon svg { width: 20px; height: 20px; }
        .stat-card--primary .stat-icon { background: #dbeafe; color: #1d4ed8; }
        .stat-card--success .stat-icon { background: #d1fae5; color: #047857; }
        .stat-card--warning .stat-icon { background: #ffedd5; color: #c2410c; }
        .stat-card--muted .stat-icon { background: #e2e8f0; color: #475569; }
        .stat-card--primary,
        .stat-card--success,
        .stat-card--warning {
            background: var(--bg-card);
            border-color: var(--border);
            color: var(--text);
        }
        .stat-card--primary .label,
        .stat-card--success .label,
        .stat-card--warning .label { color: var(--muted); }
        .stat-card--primary .value,
        .stat-card--success .value,
        .stat-card--warning .value { color: var(--text); }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }
        .stats-row .stat-card {
            min-width: 0;
            flex: none;
        }

        .card--avans {
            border-color: var(--danger);
            background: var(--danger-bg);
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 0 -4px;
            padding: 0 4px;
        }
        .table-responsive table { min-width: 640px; }
        .table-responsive--compact table { min-width: 0; width: 100%; }
        .table-responsive--wide table { min-width: 960px; }

        .app-topbar {
            display: none;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            padding-left: max(16px, env(safe-area-inset-left));
            padding-right: max(16px, env(safe-area-inset-right));
            background: var(--sidebar-bg);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 150;
            box-shadow: 0 2px 12px rgba(0,0,0,0.18);
        }
        .nav-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            min-height: 44px;
            margin: 0;
            padding: 0;
            border: none;
            border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.12);
            color: #fff;
            cursor: pointer;
            flex-shrink: 0;
            -webkit-tap-highlight-color: transparent;
        }
        .nav-toggle:hover { background: rgba(255,255,255,0.2); }
        .nav-toggle:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
        .topbar-title {
            font-weight: 700;
            font-size: 1rem;
            color: #fff;
            text-decoration: none;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .topbar-title:hover { color: #fff; text-decoration: none; opacity: 0.92; }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            z-index: 190;
            opacity: 0;
            transition: opacity 0.2s ease;
            -webkit-tap-highlight-color: transparent;
        }
        body.nav-open .sidebar-overlay {
            display: block;
            opacity: 1;
        }

        @media (max-width: 1100px) {
            .stats-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 900px) {
            body.nav-open {
                overflow: hidden;
                touch-action: none;
            }
            .app-topbar { display: flex; }
            .sidebar {
                width: min(300px, 88vw);
                z-index: 200;
                transform: translate3d(-105%, 0, 0);
                transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: none;
            }
            body.nav-open .sidebar {
                transform: translate3d(0, 0, 0);
                box-shadow: 8px 0 32px rgba(0,0,0,0.22);
            }
            .sidebar .brand {
                padding: 18px 16px;
            }
            .sidebar nav a {
                padding: 13px 12px;
                min-height: 48px;
                font-size: 0.95rem;
            }
            .main-wrap {
                margin-left: 0;
                width: 100%;
            }
            .main-wrap .container {
                padding: 0 max(16px, env(safe-area-inset-left)) 0 max(16px, env(safe-area-inset-right));
            }
            main { padding: 20px 0 32px; }
            .page-title { font-size: 1.4rem; }
            .page-subtitle { margin-bottom: 18px; }
            .card { padding: 16px; margin-bottom: 16px; }
            .form-group input,
            .form-group select,
            .form-group textarea { max-width: 100%; }
            .stats-row { grid-template-columns: 1fr; }
            .btn {
                min-height: 44px;
                padding: 10px 16px;
            }
            th, td { padding: 10px 10px; font-size: 0.875rem; }
            .pagination a, .pagination span {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            table td .flex {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            table td .flex .btn { align-self: stretch; text-align: center; justify-content: center; }
        }

        @media (min-width: 901px) {
            body.nav-open { overflow: visible; }
            body.nav-open .sidebar-overlay { display: none !important; opacity: 0 !important; }
            .sidebar {
                transform: translateZ(0);
                transition: none;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar-overlay" id="sidebar-overlay" data-close-sidebar aria-hidden="true"></div>
    <aside class="sidebar" id="app-sidebar" aria-label="Asosiy menyu">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="brand-copy">
                <span class="brand-title">Hodimlar nazorati</span>
                <span class="brand-sub">Davomat tizimi</span>
            </span>
        </a>
        <nav>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
                Bosh sahifa
            </a>
            <a href="{{ route('employees.index') }}" class="{{ request()->routeIs('employees.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Hodimlar
            </a>
            <a href="{{ route('work-schedules.index') }}" class="{{ request()->routeIs('work-schedules.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                Ish jadvali
            </a>
            <a href="{{ route('reports.monthly') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v4"/><path d="M12 11v8"/><path d="M16 7v12"/></svg>
                Hisobotlar
            </a>
            <a href="{{ route('attendance.face') }}" class="{{ request()->routeIs('attendance.face') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                Kamera davomat
            </a>
            <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.2.7.8 1.2 1.5 1.3H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                Sozlamalar
            </a>
        </nav>
        <div class="sidebar-foot">
            <div class="sidebar-user">
                <span class="sidebar-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                <span class="sidebar-user-meta">
                    <span class="sidebar-user-name">{{ auth()->user()->name ?? 'Administrator' }}</span>
                    <span class="sidebar-user-role">admin</span>
                </span>
            </div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    Chiqish
                </button>
            </form>
        </div>
    </aside>
    <div class="main-wrap">
        <header class="app-topbar">
            <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Menyuni ochish" aria-expanded="false" aria-controls="app-sidebar">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ route('dashboard') }}" class="topbar-title">Hodimlar nazorati</a>
        </header>
        <main>
            <div class="container">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('warning'))
                    <div class="alert alert-warning">{{ session('warning') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    <script>
(function() {
    function formatSumValue(val) {
        var s = (val || '').replace(/\s/g, '').replace(/[^\d]/g, '');
        if (!s) return '';
        return s.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    function initSumInputs() {
        document.querySelectorAll('input.input-sum[data-format-sum]').forEach(function(inp) {
            if (inp.dataset.sumInit) return;
            inp.dataset.sumInit = '1';
            inp.addEventListener('input', function() {
                var start = this.selectionStart, oldLen = (this.value || '').length;
                this.value = formatSumValue(this.value);
                var newStart = Math.max(0, start + (this.value.length - oldLen));
                this.setSelectionRange(newStart, newStart);
            });
            inp.addEventListener('blur', function() { this.value = formatSumValue(this.value); });
            if (inp.form && !inp.form.dataset.sumFormDone) {
                inp.form.dataset.sumFormDone = '1';
                inp.form.addEventListener('submit', function() {
                    this.querySelectorAll('input.input-sum[data-format-sum]').forEach(function(i) {
                        i.value = (i.value || '').replace(/\s/g, '');
                    });
                }, { capture: true });
            }
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initSumInputs);
    else initSumInputs();
})();

(function() {
    var mq = window.matchMedia('(max-width: 900px)');
    function closeSidebar() {
        document.body.classList.remove('nav-open');
        var t = document.getElementById('nav-toggle');
        var o = document.getElementById('sidebar-overlay');
        if (t) { t.setAttribute('aria-expanded', 'false'); t.setAttribute('aria-label', 'Menyuni ochish'); }
        if (o) o.setAttribute('aria-hidden', 'true');
    }
    function openSidebar() {
        document.body.classList.add('nav-open');
        var t = document.getElementById('nav-toggle');
        var o = document.getElementById('sidebar-overlay');
        if (t) { t.setAttribute('aria-expanded', 'true'); t.setAttribute('aria-label', 'Menyuni yopish'); }
        if (o) o.setAttribute('aria-hidden', 'false');
    }
    function toggleSidebar() {
        if (document.body.classList.contains('nav-open')) closeSidebar();
        else openSidebar();
    }
    function initNav() {
        var toggle = document.getElementById('nav-toggle');
        var overlay = document.getElementById('sidebar-overlay');
        if (toggle) toggle.addEventListener('click', toggleSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);
        document.querySelectorAll('.sidebar nav a').forEach(function(link) {
            link.addEventListener('click', function() {
                if (mq.matches) closeSidebar();
            });
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeSidebar();
    });
    function onViewportNav() {
        if (!mq.matches) closeSidebar();
    }
    if (typeof mq.addEventListener === 'function') mq.addEventListener('change', onViewportNav);
    else if (typeof mq.addListener === 'function') mq.addListener(onViewportNav);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initNav);
    else initNav();
})();
</script>
@stack('scripts')
</body>
</html>
