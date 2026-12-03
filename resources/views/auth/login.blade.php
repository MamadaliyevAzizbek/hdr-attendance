<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kirish — {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --accent: #1e4d7b;
            --accent-hover: #163a5f;
            --danger: #dc2626;
            --danger-bg: #fee2e2;
            --shadow: 0 12px 40px -18px rgba(15, 23, 42, 0.35);
            --radius: 16px;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Manrope', -apple-system, sans-serif;
            background:
                radial-gradient(ellipse 70% 55% at 12% 8%, rgba(30, 77, 123, 0.18), transparent 55%),
                radial-gradient(ellipse 60% 45% at 92% 88%, rgba(59, 130, 246, 0.12), transparent 50%),
                linear-gradient(165deg, #0b1220 0%, #1e293b 42%, #0f172a 100%);
            color: var(--text);
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            line-height: 1.55;
            font-size: 15px;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: var(--bg-card);
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: var(--radius);
            padding: 34px 30px;
            box-shadow: var(--shadow);
        }
        .login-brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }
        .login-mark {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(145deg, #3b82f6, #1e4d7b);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 22px -10px rgba(59, 130, 246, 0.8);
            flex-shrink: 0;
        }
        .login-brand {
            font-weight: 800;
            font-size: 1.25rem;
            color: var(--text);
            margin: 0;
            letter-spacing: -0.02em;
        }
        .login-kicker {
            margin: 0;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #3b82f6;
        }
        .login-sub {
            color: var(--muted);
            font-size: 0.92rem;
            margin: 14px 0 26px;
        }
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            font-weight: 700;
            font-size: 0.85rem;
            margin-bottom: 6px;
            color: var(--text);
        }
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font: inherit;
            background: #fff;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(30, 77, 123, 0.15);
        }
        .form-check {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            font-size: 0.9rem;
            color: var(--muted);
            font-weight: 600;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: 10px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            background: var(--accent);
            color: #fff;
            box-shadow: 0 10px 22px -12px rgba(30, 77, 123, 0.9);
        }
        .btn:hover { background: var(--accent-hover); }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .alert-danger {
            background: var(--danger-bg);
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-brand-row">
            <span class="login-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <div>
                <p class="login-kicker">Davomat tizimi</p>
                <h1 class="login-brand">Hodimlar nazorati</h1>
            </div>
        </div>
        <p class="login-sub">Davom etish uchun tizimga kiring</p>

        @if ($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label for="login">Login</label>
                <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Parol</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="form-check">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                Meni eslab qol
            </label>
            <button type="submit" class="btn">Kirish</button>
        </form>
    </div>
</body>
</html>
