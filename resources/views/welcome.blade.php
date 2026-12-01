<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmilePro | Tandartspraktijk</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f7f8f3; color: #18372f; font: 1rem/1.6 system-ui, sans-serif; }
        a { color: inherit; text-underline-offset: .22em; }
        a:focus-visible { outline: 3px solid #207d65; outline-offset: 4px; }
        .wrap { width: min(100% - 2rem, 70rem); margin-inline: auto; }
        .header { border-bottom: 1px solid #d8e3db; background: #fff; }
        .header .wrap, footer .wrap { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1.5rem; padding-block: 1rem; }
        .brand { font-size: 1.4rem; font-weight: 800; letter-spacing: -.04em; text-decoration: none; }
        nav { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; }
        nav a { font-weight: 600; }
        .hero { padding: clamp(2rem, 8vw, 6rem); margin-block: 2rem 1.25rem; border-radius: 1.5rem; background: #dceee3; }
        .label { margin: 0 0 .75rem; font-weight: 700; }
        h1, h2 { margin: 0; line-height: 1.1; letter-spacing: -.04em; }
        h1 { max-width: 16ch; font-size: clamp(2.5rem, 8vw, 5rem); }
        h2 { font-size: 1.75rem; }
        .intro { max-width: 38ch; margin-block: 1rem 1.5rem; }
        .button { display: inline-block; border-radius: .55rem; background: #174a3d; color: #fff; padding: .75rem 1.25rem; font-weight: 700; text-decoration: none; }
        .button:hover { background: #0d362b; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; }
        .panel { padding: clamp(1.25rem, 4vw, 2rem); border: 1px solid #d8e3db; border-radius: 1rem; background: #fff; }
        .panel p { margin-bottom: 0; }
        .panel a { overflow-wrap: anywhere; }
        dl { margin: 1rem 0 0; }
        dl div { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem .75rem; padding-block: .45rem; }
        dl div + div { border-top: 1px solid #d8e3db; }
        dd { margin: 0; }
        .demo { margin-block: 1rem 2rem; color: #465b52; font-size: .9rem; }
        .search { display: flex; flex-wrap: wrap; gap: .75rem; align-items: end; margin-block: 1.5rem 2rem; }
        .search label { display: grid; gap: .3rem; font-weight: 700; }
        .search input { min-height: 2.9rem; padding: .6rem .8rem; border: 1px solid #9db5a8; border-radius: .55rem; font: inherit; }
        .search button { min-height: 2.9rem; border: 0; border-radius: .55rem; background: #174a3d; color: #fff; padding: .6rem 1rem; font: inherit; font-weight: 700; cursor: pointer; }
        footer { border-top: 1px solid #d8e3db; }
        @media (max-width: 40rem) { .details { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header class="header">
    <div class="wrap">
        <a class="brand" href="{{ route('home') }}">SmilePro</a>
        <nav aria-label="Hoofdmenu">
            <a href="#openingstijden">Openingstijden</a>
            <a href="#contact">Contact</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Inloggen</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}">Registreren</a>
                @endif
            @endauth
        </nav>
    </div>
</header>

<main class="wrap">
    <section class="hero" aria-labelledby="home-title">
        <p class="label">Tandartspraktijk SmilePro</p>
        <h1 id="home-title">Welkom bij SmilePro</h1>
        <p class="intro">Bekijk de openingstijden of neem contact op met de praktijk voor een afspraak.</p>
        <a class="button" href="#contact">Afspraak maken</a>
    </section>

    <div class="details">
        <section class="panel" id="openingstijden" aria-labelledby="openingstijden-title">
            <h2 id="openingstijden-title">Openingstijden</h2>
            <dl>
                <div><dt>Maandag t/m vrijdag</dt><dd>08.30–17.00 uur</dd></div>
                <div><dt>Zaterdag en zondag</dt><dd>Gesloten</dd></div>
            </dl>
        </section>

        <section class="panel" id="contact" aria-labelledby="contact-title">
            <h2 id="contact-title">Contact en afspraken</h2>
            <p>Mail de praktijk om een afspraak aan te vragen.</p>
            <p><a href="mailto:afspraken@smilepro.example?subject=Afspraak%20aanvragen">afspraken@smilepro.example</a></p>
        </section>
    </div>
    <form class="search" method="GET" action="{{ route('pages.search') }}" role="search">
        <label for="pagina">Zoek een pagina <input id="pagina" name="pagina" placeholder="Bijvoorbeeld openingstijden" required></label>
        <button type="submit">Zoeken</button>
    </form>
    <p class="demo">Voorbeeldgegevens. De openingstijden zijn ter illustratie en het e-mailadres ontvangt geen berichten.</p>
</main>

<footer>
    <div class="wrap">Tandartspraktijk SmilePro</div>
</footer>
</body>
</html>
