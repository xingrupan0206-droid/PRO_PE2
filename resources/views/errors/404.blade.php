<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pagina niet gevonden | SmilePro</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f7f8f3; color: #18372f; font: 1rem/1.6 system-ui, sans-serif; }
        main { width: min(100% - 2rem, 42rem); padding: clamp(2rem, 6vw, 4rem); border: 1px solid #d8e3db; border-radius: 1.5rem; background: #fff; }
        .code { color: #207d65; font-size: .9rem; font-weight: 800; letter-spacing: .12em; }
        h1 { margin: .5rem 0; font-size: clamp(2rem, 6vw, 3.5rem); line-height: 1.1; }
        a { display: inline-block; margin-top: 1rem; border-radius: .55rem; background: #174a3d; color: #fff; padding: .75rem 1.25rem; font-weight: 700; text-decoration: none; }
        a:focus-visible { outline: 3px solid #207d65; outline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <span class="code">404</span>
        <h1>Pagina niet gevonden (404)</h1>
        <p>Deze pagina bestaat niet. Ga terug naar de homepage van SmilePro.</p>
        <a href="{{ route('home') }}">Terug naar de homepage</a>
    </main>
</body>
</html>
