<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        main { width: min(100%, 520px); padding: 40px; border: 1px solid #e2e8f0; border-radius: 16px; background: white; box-shadow: 0 16px 40px rgb(15 23 42 / 8%); text-align: center; }
        h1 { margin: 0 0 8px; font-size: 2rem; color: #0369a1; }
        p { margin: 0 0 28px; color: #475569; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        a { padding: 12px 22px; border-radius: 8px; font-weight: 700; text-decoration: none; }
        .primary { background: #0369a1; color: white; }
        .primary:hover { background: #075985; }
        .secondary { border: 1px solid #cbd5e1; color: #0f172a; }
    </style>
</head>
<body>
<main>
    <h1>SmilePro</h1>
    <p>Het praktijkbeheersysteem voor uw tandartspraktijk.</p>
    <div class="actions">
        @auth
            <a class="primary" href="{{ route('dashboard') }}">Naar dashboard</a>
        @else
            <a class="primary" href="{{ route('login') }}">Inloggen</a>
            <a class="secondary" href="{{ route('register') }}">Registreren</a>
        @endauth
    </div>
</main>
</body>
</html>
