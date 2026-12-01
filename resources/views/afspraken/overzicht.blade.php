<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Afsprakenoverzicht | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 16px max(24px, calc((100% - 1240px) / 2)); background: white; border-bottom: 1px solid #e2e8f0; }
        header strong { color: #0369a1; font-size: 1.2rem; }
        header form { margin: 0; }
        .hoofd-navigatie { display: flex; flex: 1; align-items: center; justify-content: flex-start; gap: 8px; }
        .hoofd-navigatie a { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; font-weight: 700; text-decoration: none; }
        .overzicht-link { color: #334155; }
        .overzicht-link:hover, .overzicht-link[aria-current="page"] { background: #e0f2fe; color: #075985; }
        .dashboard-link { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; background: #0369a1; color: white; font-weight: 700; text-decoration: none; }
        .dashboard-link:hover { background: #075985; color: white; }
        a { color: #0369a1; }
        button { padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; cursor: pointer; }
        main { max-width: 1240px; margin: 40px auto; padding: 0 24px; }
        section.paneel { padding: 24px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 8px; font-size: 1.8rem; }
        p { margin: 0; color: #475569; }
        .kop { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 16px; margin-bottom: 24px; }
        .week-kop { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .week-kop h2 { margin: 0; font-size: 1.25rem; }
        .periode { color: #64748b; }
        .navigatie { display: flex; align-items: center; gap: 8px; }
        .navigatie a { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 7px 12px; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; text-decoration: none; background: white; }
        .navigatie a:hover { background: #f1f5f9; }
        .huidige-week { border-color: #0284c7 !important; color: #0369a1 !important; font-weight: 700; }
        .desktop-datum-kiezer { position: relative; display: grid; width: 40px; height: 40px; place-items: center; }
        .datum-knop { display: grid; width: 100%; height: 100%; padding: 0; place-items: center; border-color: #cbd5e1; color: #0369a1; }
        .datum-knop:hover { background: #e0f2fe; }
        .datum-knop svg { width: 20px; height: 20px; }
        .datum-invoer { position: absolute; width: 1px; height: 1px; padding: 0; border: 0; opacity: 0; }
        .filter { display: flex; align-items: center; gap: 8px; }
        .filter label { font-size: .85rem; font-weight: 700; color: #334155; }
        .filter select, .filter input { min-width: 150px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; }
        .filter input[list], .dag-datum-filter input[list] { appearance: none !important; padding-right: 30px; background-image: linear-gradient(45deg, transparent 50%, #64748b 50%), linear-gradient(135deg, #64748b 50%, transparent 50%); background-position: calc(100% - 12px) 50%, calc(100% - 7px) 50%; background-repeat: no-repeat; background-size: 5px 5px; }
        .filter input[list]::-webkit-list-button, .dag-datum-filter input[list]::-webkit-list-button,
        .filter input[list]::-webkit-calendar-picker-indicator, .dag-datum-filter input[list]::-webkit-calendar-picker-indicator { display: none !important; }
        .toevoegen-knop { order: 1; display: inline-flex; min-height: 38px; align-items: center; justify-content: center; margin-left: auto; padding: 7px 12px; border: 1px solid #0369a1; border-radius: 8px; background: #0369a1; color: white; font-size: .9rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
        .toevoegen-knop:hover { border-color: #075985; background: #075985; color: white; }
        .toevoegen-knop:focus-visible { outline: 2px solid #0284c7; outline-offset: 2px; }
        .fout { margin: 0 0 20px; padding: 14px 16px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
        .succes { margin: 0 0 20px; padding: 14px 16px; border: 1px solid #bbf7d0; border-radius: 8px; background: #f0fdf4; color: #166534; }
        .week-weergave { display: block; }
        .dag-weergave { display: none; }
        .agenda-scroll { overflow-x: auto; overscroll-behavior-x: contain; -webkit-overflow-scrolling: touch; padding-bottom: 8px; }
        .agenda { display: grid; grid-template-columns: 76px repeat(7, minmax(0, 1fr)); min-width: 940px; gap: 8px; align-items: stretch; }
        .dag-kolom, .tijd-kolom { display: grid; min-width: 0; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; overflow: hidden; }
        .dag-kolom.vandaag { border-color: #38bdf8; background: #f0f9ff; }
        .dag-kop { display: flex; flex-direction: column; align-items: center; justify-content: center; border-bottom: 1px solid #e2e8f0; background: rgba(255, 255, 255, .7); }
        .dag-naam { display: block; font-size: .72rem; font-weight: 800; text-transform: uppercase; color: #475569; }
        .dag-datum { display: block; margin-top: 2px; font-size: 1rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .vandaag .dag-datum { color: #0369a1; }
        .uur-slot { min-width: 0; padding: 4px; border-top: 1px dashed #e2e8f0; }
        .uur-slot[data-uur="08:00"] { border-top: 0; }
        .afspraak { display: block; width: 100%; margin-bottom: 3px; padding: 5px 6px; border: 1px solid #bae6fd; border-radius: 7px; background: white; text-align: left; font: inherit; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
        .afspraak:hover { background: #f0f9ff; border-color: #38bdf8; }
        .afspraak:focus-visible { outline: 2px solid #0284c7; outline-offset: 1px; }
        .tijd { display: block; font-size: .72rem; font-weight: 800; color: #0369a1; font-variant-numeric: tabular-nums; }
        .klant { display: block; margin-top: 1px; font-size: .74rem; font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; }
        .status { display: inline-block; margin-top: 3px; padding: 1px 6px; border-radius: 999px; background: #e0f2fe; color: #075985; font-size: .62rem; font-weight: 700; }
        .tijd-kolom { position: sticky; left: 0; z-index: 3; background: white; box-shadow: 10px 0 18px rgba(15, 23, 42, .06); }
        .tijd-kolom .dag-kop { background: #f1f5f9; }
        .uur-label { display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; border-top: 1px dashed #e2e8f0; color: #475569; font-size: .72rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .uur-label:first-of-type, .tijd-kolom .dag-kop + .uur-label { border-top: 0; }
        .scroll-hint { display: none; margin-top: 8px; font-size: .75rem; color: #64748b; }

        .dag-overzicht-kop { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .dag-lijst { border-top: 1px solid #e2e8f0; }
        .dag-item { border-bottom: 1px solid #e2e8f0; }
        .dag-samenvatting { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 10px; color: #475569; cursor: pointer; list-style: none; }
        .dag-samenvatting::-webkit-details-marker { display: none; }
        .dag-samenvatting::after { width: 8px; height: 8px; flex: 0 0 8px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; content: ''; transform: rotate(45deg) translateY(-2px); transition: transform .15s ease; }
        .dag-item[open] .dag-samenvatting { border-radius: 999px; background: #0284c7; color: white; font-weight: 700; }
        .dag-item[open] .dag-samenvatting::after { transform: rotate(225deg) translate(-2px, -2px); }
        .dag-afspraken { display: grid; gap: 8px; padding: 12px 8px 16px; }
        .mobiele-afspraak { display: grid; grid-template-columns: 68px minmax(0, 1fr); align-items: center; gap: 12px; padding: 9px 6px; border-bottom: 1px solid #f1f5f9; color: #0f172a; text-align: left; }
        .mobiele-tijd { color: #0284c7; font-size: .95rem; line-height: 1.3; font-variant-numeric: tabular-nums; }
        .mobiele-details { min-width: 0; }
        .mobiele-klant { display: block; font-weight: 700; overflow-wrap: anywhere; }
        .mobiele-medewerker { display: block; color: #64748b; font-size: .82rem; }
        .dag-leeg { padding: 10px 6px; color: #64748b; font-size: .9rem; }
        .dag-datum-filter { display: flex; align-items: center; gap: 8px; }
        .dag-datum-filter label { color: #334155; font-size: .85rem; font-weight: 700; }
        .dag-datum-filter select, .dag-datum-filter input[type="text"] { min-width: 0; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; }
        .dag-navigatie { display: none; }

        .popup { width: min(420px, calc(100vw - 32px)); max-height: calc(100vh - 32px); overflow-y: auto; padding: 0; border: 0; border-radius: 14px; background: white; color: #0f172a; box-shadow: 0 24px 60px rgba(15, 23, 42, .25); }
        .popup::backdrop { background: rgba(15, 23, 42, .55); }
        .popup-inhoud { padding: 24px; }
        .popup-kop { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; }
        .popup-kop h3 { margin: 2px 0 0; font-size: 1.25rem; }
        .popup-tijd { color: #0369a1; font-size: .8rem; font-weight: 800; font-variant-numeric: tabular-nums; }
        .sluiten { padding: 0 4px; border: 0; background: transparent; color: #64748b; font-size: 1.6rem; line-height: 1; }
        .popup dl { margin: 16px 0 0; }
        .popup dt { margin-top: 12px; font-size: .75rem; font-weight: 800; text-transform: uppercase; color: #64748b; }
        .popup dd { margin: 2px 0 0; overflow-wrap: anywhere; }
        .popup-acties { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 24px; }
        .popup-acties form { margin: 0; }
        .popup-acties.hoofd-acties { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .popup-acties-rij { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .popup-acties button { border-color: #0284c7; background: #0284c7; color: white; font-weight: 700; }
        .popup-acties .wijzig-knop { display: inline-flex; align-items: center; padding: 9px 14px; border: 1px solid #0284c7; border-radius: 8px; background: #0284c7; color: white; font-weight: 700; text-decoration: none; }
        .popup-acties .wijzig-knop:hover { border-color: #0369a1; background: #0369a1; }
        .popup-acties .annuleer-knop, .popup-acties .annuleer-bevestigd { border-color: #d97706; background: #d97706; color: white; font-weight: 700; }
        .popup-acties .annuleer-knop:hover, .popup-acties .annuleer-bevestigd:hover { border-color: #b45309; background: #b45309; }
        .popup-acties .verwijder-knop, .popup-acties .verwijder-bevestigd { border-color: #dc2626; background: #dc2626; color: white; font-weight: 700; }
        .popup-acties .annuleren { border-color: #cbd5e1; background: white; color: #0f172a; }
        .bevestiging-acties { justify-content: flex-end; }
        .bevestiging-acties form { display: flex; }

        @media (max-width: 1100px) {
            .scroll-hint { display: block; }
        }
        @media (max-width: 900px) {
            .week-weergave { display: none; }
            .dag-weergave { display: block; }
            .scroll-hint { display: none; }
            .kop { align-items: stretch; }
            main { padding-bottom: 100px; }
            .dag-navigatie { position: fixed; right: 0; bottom: 0; left: 0; z-index: 5; display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 10px max(20px, calc((100% - 500px) / 2)) calc(10px + env(safe-area-inset-bottom)); border-top: 1px solid #e2e8f0; background: #f8fafc; box-shadow: 0 -4px 16px rgba(15, 23, 42, .08); }
            .dag-navigatie a, .datum-keuze { display: grid; width: 46px; height: 46px; place-items: center; border: 0; border-radius: 12px; background: transparent; color: #0369a1; text-decoration: none; }
            .dag-navigatie a:hover, .datum-keuze:hover { background: #e0f2fe; }
            .dag-navigatie svg { width: 21px; height: 21px; }
            .datum-keuze { width: 52px; height: 46px; border: 1px solid #cbd5e1; background: white; }
            .dag-datum-filter { width: 100%; }
            .dag-datum-filter select, .dag-datum-filter input[type="text"] { flex: 1; }
        }
        @media (max-width: 700px) {
            header { flex-wrap: wrap; padding: 12px 16px; }
            .hoofd-navigatie { order: 3; flex-basis: 100%; justify-content: flex-start; }
            .dashboard-link { order: 1; }
            header form { order: 2; }
            main { margin: 24px auto; padding: 0 16px; }
            section.paneel { padding: 16px; }
            h1 { font-size: 1.5rem; }
            .agenda { gap: 6px; }
            .uur-slot { padding: 3px; }
            .uur-label { padding-right: 5px; font-size: .68rem; }
            .popup-inhoud { padding: 18px; }
        }
        @media (max-width: 600px) {
            .agenda { min-width: 860px; grid-template-columns: 58px repeat(7, minmax(0, 1fr)); }
            .dag-kop { padding: 4px 2px; }
            .dag-naam { font-size: .66rem; }
            .dag-datum { font-size: .9rem; }
            .afspraak { padding: 4px 5px; }
            .klant { font-size: .78rem; }
            .status { font-size: .6rem; }
            .dag-overzicht-kop { align-items: flex-start; }
            .dag-samenvatting { padding: 12px 8px; }
            .dag-afspraken { padding-right: 2px; padding-left: 2px; }
            .mobiele-afspraak { grid-template-columns: 60px minmax(0, 1fr); gap: 10px; }
        }
    </style>
</head>
<body>
<header>
    <strong>SmilePro</strong>
    @includeUnless($verbindingOnbeschikbaar ?? false, 'partials.app-navigation')
    <a class="dashboard-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Uitloggen</button>
    </form>
</header>
<main>
    @include('partials.flash-error')
    <section class="paneel">
        <div class="kop">
            <div>
                <h1>Afsprakenoverzicht</h1>
                <p>Klik op een afspraak om de gegevens in een popup te bekijken.</p>
            </div>
        </div>

        @if ($foutmelding ?? null)
            <p class="fout" role="alert">{{ $foutmelding }}</p>
        @endif
        @if (in_array(session('melding'), ['Geen afspraak gevonden', 'Afspraak niet gevonden'], true))
            <p class="fout" role="alert">{{ session('melding') }}</p>
        @elseif (session('melding'))
            <p class="succes" role="status">{{ session('melding') }}</p>
        @endif

        <div class="week-weergave">
            <div class="kop">
                <div class="week-kop">
                    <h2>{{ $week['label'] }}</h2>
                    <span class="periode">{{ $week['periode'] }}</span>
                    <nav class="navigatie" aria-label="Week navigatie">
                        <a href="{{ route('afspraken.overzicht', array_filter(['week' => $week['vorige'], 'status' => $statusFilter, 'medewerker' => $medewerkerFilter])) }}" aria-label="Vorige week">&larr; Vorige</a>
                        <a class="{{ $week['sleutel'] === $week['huidige'] ? 'huidige-week' : '' }}" href="{{ route('afspraken.overzicht', array_filter(['status' => $statusFilter, 'medewerker' => $medewerkerFilter])) }}">Deze week</a>
                        <a href="{{ route('afspraken.overzicht', array_filter(['week' => $week['volgende'], 'status' => $statusFilter, 'medewerker' => $medewerkerFilter])) }}" aria-label="Volgende week">Volgende &rarr;</a>
                    </nav>
                    <form class="desktop-datum-kiezer" method="GET" action="{{ route('afspraken.overzicht') }}">
                        @if ($statusFilter)
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        @if ($medewerkerFilter !== null && $medewerkerFilter !== '')
                            <input type="hidden" name="medewerker" value="{{ $medewerkerFilter }}">
                        @endif
                        <button class="datum-knop" type="button" data-datum-kiezer="desktop-datum-kiezer" aria-label="Kies een datum">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
                        </button>
                        <input class="datum-invoer" id="desktop-datum-kiezer" type="date" name="datum" value="{{ $dag['datum'] }}" aria-label="Kies jaar, maand en dag" onchange="this.form.submit()">
                    </form>
                </div>

                <form class="filter" method="GET" action="{{ route('afspraken.overzicht') }}">
                    <input type="hidden" name="week" value="{{ $week['sleutel'] }}">
                    @if (! ($foutmelding ?? null))
                        @can('add-appointment')
                            <a class="toevoegen-knop" href="{{ route('afspraken.create') }}"><span aria-hidden="true">+</span> Toevoegen</a>
                        @endcan
                    @endif
                    @if (! ($verbindingOnbeschikbaar ?? false) && Gate::allows('filter-appointment-by-employee'))
                        <label for="medewerker-week">Medewerker</label>
                        <input id="medewerker-week" type="text" name="medewerker" list="medewerkers-week" value="{{ $medewerkerFilter }}" placeholder="Typ een medewerker" autocomplete="off" onchange="this.form.submit()">
                        <datalist id="medewerkers-week">
                            @foreach ($medewerkers as $medewerkerNaam)
                                <option value="{{ $medewerkerNaam }}">
                            @endforeach
                        </datalist>
                    @endif
                    <label for="status-week">Status</label>
                    <select id="status-week" name="status" onchange="this.form.submit()">
                        <option value="">Alle statussen</option>
                        @foreach ($statusLabels as $waarde => $label)
                            <option value="{{ $waarde }}" @selected($statusFilter === $waarde)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">Toepassen</button></noscript>
                </form>
            </div>

            @php
                $weekRijen = $heeftBuitenWerktijd ? $uren->concat(['buiten']) : $uren;
                $rijhoogtes = $weekRijen->map(function (string $uur) use ($afsprakenPerDagUur): int {
                    $maxAantalAfspraken = $afsprakenPerDagUur
                        ->map(fn ($perDag): int => $perDag->get($uur, collect())->count())
                        ->max() ?? 0;

                    return max(74, $maxAantalAfspraken * 76 + 8);
                });
                $gridTemplateRows = '58px '.$rijhoogtes
                    ->map(fn (int $hoogte): string => $hoogte.'px')
                    ->implode(' ');
            @endphp

            <p class="scroll-hint">Veeg horizontaal om alle dagen van de week te bekijken.</p>

            <div class="agenda-scroll">
            <div class="agenda">
                <aside class="tijd-kolom" aria-label="Tijd" style="grid-template-rows: {{ $gridTemplateRows }};">
                    <div class="dag-kop"><span class="dag-naam">Tijd</span></div>
                    @foreach ($weekRijen as $uur)
                        <div class="uur-label">{{ $uur === 'buiten' ? 'Buiten' : $uur }}</div>
                    @endforeach
                </aside>

                @foreach ($week['dagen'] as $weekDag)
                    @php
                        $afsprakenOpDag = $afsprakenPerDagUur->get($weekDag['datum'], collect());
                    @endphp
                    <div class="dag-kolom {{ $weekDag['datum'] === $week['vandaag'] ? 'vandaag' : '' }}" style="grid-template-rows: {{ $gridTemplateRows }};">
                        <div class="dag-kop">
                            <span class="dag-naam">{{ $weekDag['naam'] }}</span>
                            <span class="dag-datum">{{ $weekDag['dag'] }} {{ $weekDag['maand'] }}</span>
                        </div>

                        @foreach ($weekRijen as $uur)
                            <div class="uur-slot" data-uur="{{ $uur }}">
                                @foreach ($afsprakenOpDag->get($uur, collect()) as $afspraak)
                                    <button type="button" class="afspraak" data-afspraak="afspraak-{{ $afspraak['id'] }}" aria-label="Bekijk afspraak van {{ $afspraak['klant'] }} van {{ $afspraak['tijdstip'] }} tot {{ $afspraak['eind_tijd'] ?? $afspraak['tijdstip'] }}">
                                        <span class="tijd">{{ $afspraak['tijdstip'] }}@if ($afspraak['eind_tijd'])&ndash;{{ $afspraak['eind_tijd'] }}@endif</span>
                                        <span class="klant">{{ $afspraak['klant'] }}</span>
                                        <span class="status">{{ $afspraak['status'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            </div>
        </div>

        <div class="dag-weergave">
            <div class="dag-overzicht-kop">
                <div class="week-kop">
                    <h2>{{ $week['label'] }}</h2>
                    <span class="periode">{{ $week['periode'] }}</span>
                </div>
                <form class="dag-datum-filter" method="GET" action="{{ route('afspraken.overzicht') }}">
                    <input type="hidden" name="datum" value="{{ $dag['datum'] }}">
                    @if (! ($foutmelding ?? null))
                        @can('add-appointment')
                            <a class="toevoegen-knop" href="{{ route('afspraken.create') }}"><span aria-hidden="true">+</span> Toevoegen</a>
                        @endcan
                    @endif
                    @if (! ($verbindingOnbeschikbaar ?? false) && Gate::allows('filter-appointment-by-employee'))
                        <label for="medewerker-dag">Medewerker</label>
                        <input id="medewerker-dag" type="text" name="medewerker" list="medewerkers-dag" value="{{ $medewerkerFilter }}" placeholder="Typ een medewerker" autocomplete="off" onchange="this.form.submit()">
                        <datalist id="medewerkers-dag">
                            @foreach ($medewerkers as $medewerkerNaam)
                                <option value="{{ $medewerkerNaam }}">
                            @endforeach
                        </datalist>
                    @endif
                    <label for="status-dag">Status</label>
                    <select id="status-dag" name="status" onchange="this.form.submit()">
                        <option value="">Alle statussen</option>
                        @foreach ($statusLabels as $waarde => $label)
                            <option value="{{ $waarde }}" @selected($statusFilter === $waarde)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">Toepassen</button></noscript>
                </form>
            </div>

            <div class="dag-lijst">
                @foreach ($week['dagen'] as $weekDag)
                    @php
                        $afsprakenOpDag = $afsprakenPerDag->get($weekDag['datum'], collect());
                    @endphp
                    <details class="dag-item" @if ($weekDag['datum'] === $dag['datum']) open @endif>
                        <summary class="dag-samenvatting">
                            <span>{{ ucfirst($weekDag['naam']) }} {{ $weekDag['dag'] }} {{ $weekDag['maandVoluit'] }}</span>
                        </summary>
                        <div class="dag-afspraken">
                            @forelse ($afsprakenOpDag as $afspraak)
                                <button type="button" class="afspraak mobiele-afspraak" data-afspraak="afspraak-{{ $afspraak['id'] }}" aria-label="Bekijk afspraak van {{ $afspraak['klant'] }} van {{ $afspraak['tijdstip'] }} tot {{ $afspraak['eind_tijd'] ?? $afspraak['tijdstip'] }}">
                                    <span class="mobiele-tijd">{{ $afspraak['tijdstip'] }}@if ($afspraak['eind_tijd'])<br>{{ $afspraak['eind_tijd'] }}@endif</span>
                                    <span class="mobiele-details">
                                        <span class="mobiele-klant">{{ $afspraak['klant'] }}</span>
                                        <span class="mobiele-medewerker">{{ $afspraak['medewerker'] }}</span>
                                        <span class="status">{{ $afspraak['status'] }}</span>
                                    </span>
                                </button>
                            @empty
                                <p class="dag-leeg">Geen afspraken op deze dag.</p>
                            @endforelse
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</main>

@foreach ($popupAfspraken as $afspraak)
    <dialog class="popup" id="afspraak-{{ $afspraak['id'] }}">
        <div class="popup-inhoud">
            <div class="popup-kop">
                <div>
                    <span class="popup-tijd">{{ $afspraak['datum'] }} &middot; {{ $afspraak['tijdstip'] }}@if ($afspraak['eind_tijd']) t/m {{ $afspraak['eind_tijd'] }}@endif</span>
                    <h3>{{ $afspraak['klant'] }}</h3>
                </div>
                <form method="dialog">
                    <button class="sluiten" type="submit" aria-label="Sluiten">&times;</button>
                </form>
            </div>

            <dl>
                <dt>Datum</dt>
                <dd>{{ $afspraak['datum'] }}</dd>
                <dt>Tijdstip</dt>
                <dd>{{ $afspraak['tijdstip'] }}@if ($afspraak['eind_tijd']) t/m {{ $afspraak['eind_tijd'] }}@endif</dd>
                <dt>Medewerker</dt>
                <dd>{{ $afspraak['medewerker'] }}</dd>
                <dt>Klant</dt>
                <dd>{{ $afspraak['klant'] }}</dd>
                <dt>Status</dt>
                <dd>{{ $afspraak['status'] }}</dd>
                @if ($afspraak['opmerking'])
                    <dt>Opmerking</dt>
                    <dd>{{ $afspraak['opmerking'] }}</dd>
                @endif
            </dl>

            <div class="popup-acties hoofd-acties">
                <div class="popup-acties-rij">
                    @can('delete-appointment')
                        <button class="verwijder-knop" type="button" data-bevestig-verwijderen="bevestig-verwijderen-{{ $afspraak['id'] }}">Verwijderen</button>
                    @endcan
                    @can('edit-appointment')
                        <a class="wijzig-knop" href="{{ route('afspraken.edit', $afspraak['id']) }}">Wijzigen</a>
                    @endcan
                </div>
                <div class="popup-acties-rij">
                    @can('cancel-appointment')
                        <button class="annuleer-knop" type="button" data-bevestig-annuleren="bevestig-annuleren-{{ $afspraak['id'] }}">Annuleren</button>
                    @endcan
                    <form method="dialog">
                        <button type="submit">Sluiten</button>
                    </form>
                </div>
            </div>
        </div>
    </dialog>

    @if (! ($verbindingOnbeschikbaar ?? false) && Gate::allows('delete-appointment'))
        <dialog class="popup" id="bevestig-verwijderen-{{ $afspraak['id'] }}" aria-labelledby="bevestig-verwijderen-titel-{{ $afspraak['id'] }}">
            <div class="popup-inhoud">
                <div class="popup-kop">
                    <div>
                        <h3 id="bevestig-verwijderen-titel-{{ $afspraak['id'] }}">Weet je zeker dat je deze afspraak wilt verwijderen?</h3>
                    </div>
                </div>
                <div class="popup-acties bevestiging-acties">
                    <form method="dialog">
                        <button class="annuleren" type="submit">Annuleren</button>
                    </form>
                    <form method="POST" action="{{ route('afspraken.destroy', $afspraak['id']) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="week" value="{{ $week['sleutel'] }}">
                        @if (request()->filled('datum'))
                            <input type="hidden" name="datum" value="{{ request()->query('datum') }}">
                        @endif
                        @if ($statusFilter)
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        @if ($medewerkerFilter !== null && $medewerkerFilter !== '')
                            <input type="hidden" name="medewerker" value="{{ $medewerkerFilter }}">
                        @endif
                        <button class="verwijder-bevestigd" type="submit">Verwijderen</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif

    @if (! ($verbindingOnbeschikbaar ?? false) && Gate::allows('cancel-appointment'))
        <dialog class="popup" id="bevestig-annuleren-{{ $afspraak['id'] }}" aria-labelledby="bevestig-annuleren-titel-{{ $afspraak['id'] }}">
            <div class="popup-inhoud">
                <div class="popup-kop">
                    <div>
                        <h3 id="bevestig-annuleren-titel-{{ $afspraak['id'] }}">Weet je zeker dat je deze afspraak wilt verwijderen?</h3>
                    </div>
                </div>
                <div class="popup-acties bevestiging-acties">
                    <form method="dialog">
                        <button class="annuleren" type="submit">Annuleren</button>
                    </form>
                    <form method="POST" action="{{ route('afspraken.cancel', $afspraak['id']) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="week" value="{{ $week['sleutel'] }}">
                        @if (request()->filled('datum'))
                            <input type="hidden" name="datum" value="{{ request()->query('datum') }}">
                        @endif
                        @if ($statusFilter)
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                        @endif
                        @if ($medewerkerFilter !== null && $medewerkerFilter !== '')
                            <input type="hidden" name="medewerker" value="{{ $medewerkerFilter }}">
                        @endif
                        <button class="annuleer-bevestigd" type="submit">Ja</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif
@endforeach

<form class="dag-navigatie" method="GET" action="{{ route('afspraken.overzicht') }}" aria-label="Datum kiezen">
    @if ($statusFilter)
        <input type="hidden" name="status" value="{{ $statusFilter }}">
    @endif
    @if ($medewerkerFilter !== null && $medewerkerFilter !== '')
        <input type="hidden" name="medewerker" value="{{ $medewerkerFilter }}">
    @endif
    <a href="{{ route('afspraken.overzicht', array_filter(['datum' => $dag['vorige'], 'status' => $statusFilter, 'medewerker' => $medewerkerFilter])) }}" aria-label="Vorige dag">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    </a>
    <button class="datum-keuze" type="button" data-datum-kiezer="dag-datum-kiezer" aria-label="Kies een datum">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>
    </button>
    <input class="datum-invoer" id="dag-datum-kiezer" type="date" name="datum" value="{{ $dag['datum'] }}" aria-label="Kies jaar, maand en dag" onchange="this.form.submit()">
    <a href="{{ route('afspraken.overzicht', array_filter(['datum' => $dag['volgende'], 'status' => $statusFilter, 'medewerker' => $medewerkerFilter])) }}" aria-label="Volgende dag">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </a>
</form>

<script>
    document.querySelectorAll('[data-datum-kiezer]').forEach((knop) => {
        knop.addEventListener('click', () => {
            const datumKiezer = document.getElementById(knop.dataset.datumKiezer);

            if (typeof datumKiezer.showPicker === 'function') {
                datumKiezer.showPicker();
            } else {
                datumKiezer.focus();
                datumKiezer.click();
            }
        });
    });

    document.querySelectorAll('[data-afspraak]').forEach((knop) => {
        knop.addEventListener('click', () => {
            const popup = document.getElementById(knop.dataset.afspraak);

            if (popup) {
                popup.showModal();
            }
        });
    });

    document.querySelectorAll('[data-bevestig-verwijderen]').forEach((knop) => {
        knop.addEventListener('click', () => {
            const bevestiging = document.getElementById(knop.getAttribute('data-bevestig-verwijderen'));

            if (bevestiging) {
                bevestiging.showModal();
            }
        });
    });

    document.querySelectorAll('[data-bevestig-annuleren]').forEach((knop) => {
        knop.addEventListener('click', () => {
            const bevestiging = document.getElementById(knop.getAttribute('data-bevestig-annuleren'));

            if (bevestiging) {
                bevestiging.showModal();
            }
        });
    });

    document.querySelectorAll('dialog.popup').forEach((popup) => {
        popup.addEventListener('click', (event) => {
            if (event.target === popup) {
                popup.close();
            }
        });
    });

</script>
</body>
</html>
