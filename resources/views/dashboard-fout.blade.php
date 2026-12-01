<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 16px max(24px, calc((100% - 1040px) / 2)); background: white; border-bottom: 1px solid #e2e8f0; }
        header strong { color: #0369a1; font-size: 1.2rem; }
        nav { display: flex; flex: 1; align-items: center; justify-content: flex-start; gap: 8px; }
        nav a, .dashboard-link { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; font-weight: 700; text-decoration: none; }
        .overzicht-link { color: #334155; }
        .overzicht-link:hover { background: #e0f2fe; color: #075985; }
        .dashboard-link { background: #0369a1; color: white; }
        .dashboard-link:hover { background: #075985; }
        header form { margin: 0; }
        button { padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; cursor: pointer; }
        main { display: grid; max-width: 1040px; gap: 20px; margin: 48px auto; padding: 0 24px; }
        section { padding: 28px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 18px; font-size: 1.8rem; }
        h2 { margin: 0 0 14px; font-size: 1.25rem; }
        .fout { margin: 0; padding: 14px 16px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; color: #991b1b; }
        .dashboard-acties { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
        .dashboard-knop { display: inline-flex; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; color: #0369a1; font-weight: 700; text-decoration: none; }
        .dashboard-knop:hover { border-color: #7dd3fc; background: #f0f9ff; }
        @media (max-width: 560px) {
            header { flex-wrap: wrap; padding: 12px 16px; }
            nav { order: 3; flex-basis: 100%; }
            main { margin: 28px auto; }
            section { padding: 20px; }
        }
    </style>
</head>
<body>
<header>
    <strong>SmilePro</strong>
    <nav aria-label="Hoofdnavigatie">
        <a class="overzicht-link" href="{{ route('afspraken.overzicht') }}">Afsprakenoverzicht</a>
    </nav>
    <a class="dashboard-link" href="{{ route('dashboard') }}" aria-current="page">Dashboard</a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Uitloggen</button>
    </form>
</header>
<main>
    @include('partials.flash-error')
    <section>
        <h1>Dashboard</h1>
        <h2>Aankomende afspraken</h2>
        <p class="fout" role="alert">{{ $foutmelding }}</p>
        <div class="dashboard-acties">
            <a class="dashboard-knop" href="{{ route('afspraken.overzicht') }}">Alle afspraken</a>
        </div>
    </section>
</main>
</body>
</html>
