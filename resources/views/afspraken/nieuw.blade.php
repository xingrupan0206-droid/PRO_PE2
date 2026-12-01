@php
    $isWijzigen = $isWijzigen ?? false;
    $afspraakId = $afspraakId ?? null;
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isWijzigen ? 'Afspraak wijzigen' : 'Nieuwe afspraak' }} | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 16px max(24px, calc((100% - 720px) / 2)); background: white; border-bottom: 1px solid #e2e8f0; }
        header strong { color: #0369a1; font-size: 1.2rem; }
        header form { margin: 0; }
        .hoofd-navigatie { display: flex; flex: 1; align-items: center; justify-content: flex-start; gap: 8px; }
        .hoofd-navigatie a { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; font-weight: 700; text-decoration: none; }
        .overzicht-link { color: #334155; }
        .overzicht-link:hover, .overzicht-link[aria-current="page"] { background: #e0f2fe; color: #075985; }
        .dashboard-link { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; background: #0369a1; color: white; font-weight: 700; text-decoration: none; }
        .dashboard-link:hover { background: #075985; color: white; }
        a { color: #0369a1; }
        button { padding: 10px 16px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; cursor: pointer; }
        main { max-width: 720px; margin: 48px auto; padding: 0 24px; }
        section { padding: 28px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 8px; font-size: 1.8rem; }
        p { margin: 0; color: #475569; }
        .terug { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 9px; background: white; color: #0369a1; font-weight: 650; text-decoration: none; transition: background-color .15s, border-color .15s, transform .15s; }
        .terug:hover { border-color: #7dd3fc; background: #f0f9ff; transform: translateX(-2px); }
        .terug:focus-visible { outline: 3px solid #bae6fd; outline-offset: 2px; }
        .fout { margin: 16px 0 0; padding: 14px 16px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
        form.nieuw-afspraak { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-top: 24px; }
        .veld { display: flex; flex-direction: column; gap: 6px; }
        .veld-vol { grid-column: 1 / -1; }
        .tijden-groep { display: grid; grid-column: 1 / -1; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; padding: 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; }
        label { font-size: .85rem; font-weight: 700; color: #334155; }
        input, select, textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; }
        input:focus, select:focus, textarea:focus { outline: 2px solid #38bdf8; outline-offset: 1px; border-color: #0284c7; }
        textarea { min-height: 92px; resize: vertical; }
        .tijdkiezer { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 46px; gap: 6px; }
        .tijdkiezer-knop { display: flex; width: 46px; min-height: 46px; align-items: center; justify-content: center; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; color: #0f172a; }
        .tijdkiezer-knop:hover { border-color: #7dd3fc; background: #f8fcff; }
        .tijdkiezer-knop[aria-expanded="true"] { border-color: #0284c7; box-shadow: 0 0 0 2px #bae6fd; }
        .tijdkiezer-knop:focus-visible { outline: 3px solid #bae6fd; outline-offset: 2px; }
        .tijdkiezer-knop:disabled { border-color: #e2e8f0; background: #f8fafc; color: #94a3b8; cursor: not-allowed; }
        input[aria-invalid="true"] { border-color: #b91c1c; }
        .tijdkiezer-icoon { width: 19px; height: 19px; flex: 0 0 19px; color: #0369a1; }
        .tijdkiezer-menu { position: absolute; top: calc(100% + 8px); left: 0; z-index: 20; width: 100%; min-width: 190px; padding: 8px; border: 1px solid #dbe5ed; border-radius: 12px; background: white; box-shadow: 0 16px 36px rgb(15 23 42 / 18%); }
        .tijdkiezer-menu[hidden] { display: none; }
        .tijdkiezer-menu.boven { top: auto; bottom: calc(100% + 8px); }
        .tijdkiezer-opties { display: grid; max-height: 232px; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; overflow-y: auto; overscroll-behavior: contain; }
        .tijdkiezer-optie { width: 100%; padding: 8px 4px; border: 0; border-radius: 7px; background: white; color: #334155; font-size: .9rem; font-variant-numeric: tabular-nums; }
        .tijdkiezer-optie:hover, .tijdkiezer-optie:focus-visible { border-color: transparent; background: #e0f2fe; color: #075985; outline: none; }
        .tijdkiezer-optie[aria-selected="true"] { background: #0369a1; color: white; font-weight: 700; }
        .tijdkiezer-optie:disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }
        .tijdkiezer-optie:disabled:hover { background: #f1f5f9; color: #94a3b8; }
        .veld-fout { color: #b91c1c; font-size: .8rem; }
        .veld-status { color: #475569; font-size: .8rem; }
        .acties { display: flex; justify-content: flex-end; gap: 12px; margin-top: 8px; }
        .primair { border-color: #0284c7; background: #0284c7; color: white; font-weight: 700; }
        .primair:hover { background: #0369a1; }
        .status-lezen { background: #f8fafc; color: #475569; }
        @media (max-width: 600px) {
            header { flex-wrap: wrap; padding: 12px 16px; }
            .hoofd-navigatie { order: 3; flex-basis: 100%; justify-content: flex-start; }
            .dashboard-link { order: 1; }
            header form { order: 2; }
            form.nieuw-afspraak { grid-template-columns: 1fr; }
            .tijden-groep { grid-template-columns: 1fr; gap: 14px; padding: 12px; }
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
    <a class="terug" href="{{ route('afspraken.overzicht') }}">&larr; Terug naar afsprakenoverzicht</a>

    <section>
        <h1>{{ $isWijzigen ? 'Afspraak wijzigen' : 'Nieuwe afspraak toevoegen' }}</h1>
        <p>{{ $isWijzigen ? 'Pas de afspraakgegevens aan. Bij een wijziging van datum of tijd wordt de status automatisch op verzet gezet.' : 'Vul de gegevens in om een afspraak in te plannen.' }}</p>

        @php
            $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
        @endphp

        @if ($foutmelding ?? null)
            <p class="fout" role="alert">{{ $foutmelding }}</p>
        @endif

        @if ($errors->any())
            <ul class="fout" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @php
            $nu = now();
            $datumWaarde = old('datum', $oud['datum'] ?? '');
            $minutenTotVolgendeKwartier = 15 - ($nu->minute % 15);
            $minimaleTijdVandaag = $nu->copy()->addMinutes($minutenTotVolgendeKwartier)->startOfMinute()->format('H:i');
        @endphp

        <form class="nieuw-afspraak" method="POST" action="{{ $isWijzigen ? route('afspraken.update', $afspraakId) : route('afspraken.store') }}" data-beschikbaarheid-url="{{ route('afspraken.beschikbaarheid') }}" data-afspraak-id="{{ $afspraakId ?? '' }}" data-oude-medewerker="{{ old('medewerker_id', $oud['medewerker_id'] ?? '') }}">
            @csrf
            @if ($isWijzigen)
                @method('PUT')
            @endif

            <div class="veld">
                <label for="datum">Datum</label>
                <input id="datum" type="date" name="datum" @unless ($isWijzigen)min="{{ $nu->toDateString() }}" @endunless data-vandaag="{{ $nu->toDateString() }}" data-minimale-tijd="{{ $minimaleTijdVandaag }}" data-tijdzone="{{ config('app.timezone') }}" value="{{ $datumWaarde }}" required>
                @error('datum')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="veld">
                <label for="medewerker_id">Medewerker</label>
                <select id="medewerker_id" name="medewerker_id" required disabled>
                    <option value="">Kies eerst een datum</option>
                </select>
                @error('medewerker_id')<span class="veld-fout">{{ $message }}</span>@enderror
                <span id="medewerker-beschikbaarheid" class="veld-status" role="status" aria-live="polite"></span>
            </div>

            <div class="tijden-groep">
                <div class="veld">
                    <label id="begintijd-label" for="tijdstip">Begintijd</label>
                    <div class="tijdkiezer" data-tijdkiezer="begin">
                        <input id="tijdstip" type="text" name="tijdstip" inputmode="text" autocomplete="off" maxlength="5" placeholder="uu:mm" value="{{ old('tijdstip', $oud['tijdstip'] ?? '') }}" required disabled>
                        <button id="begintijd-knop" class="tijdkiezer-knop" type="button" aria-label="Kies begintijd uit de lijst" aria-haspopup="listbox" aria-expanded="false" aria-controls="begintijd-opties" disabled>
                            <svg class="tijdkiezer-icoon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </button>
                        <div id="begintijd-opties" class="tijdkiezer-menu" role="listbox" aria-labelledby="begintijd-label" hidden></div>
                    </div>
                    @error('tijdstip')<span class="veld-fout">{{ $message }}</span>@enderror
                    <span class="veld-fout" data-tijdkiezer-fout="begin" role="alert" hidden></span>
                </div>

                <div class="veld">
                    <label id="eindtijd-label" for="eind_tijd">Eindtijd</label>
                    <div class="tijdkiezer" data-tijdkiezer="eind">
                        <input id="eind_tijd" type="text" name="eind_tijd" inputmode="text" autocomplete="off" maxlength="5" placeholder="uu:mm" value="{{ old('eind_tijd', $oud['eind_tijd'] ?? '') }}" required disabled>
                        <button id="eindtijd-knop" class="tijdkiezer-knop" type="button" aria-label="Kies eindtijd uit de lijst" aria-haspopup="listbox" aria-expanded="false" aria-controls="eindtijd-opties" disabled>
                            <svg class="tijdkiezer-icoon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </button>
                        <div id="eindtijd-opties" class="tijdkiezer-menu" role="listbox" aria-labelledby="eindtijd-label" hidden></div>
                    </div>
                    @error('eind_tijd')<span class="veld-fout">{{ $message }}</span>@enderror
                    <span class="veld-fout" data-tijdkiezer-fout="eind" role="alert" hidden></span>
                </div>
            </div>

            <div class="veld">
                <label for="klant_id">Patiënt</label>
                @if ($isWijzigen)
                    <input id="klant_id" class="status-lezen" type="text" value="{{ $klanten[$oud['klant_id']] ?? '' }}" readonly aria-readonly="true">
                @else
                    <select id="klant_id" name="klant_id" required>
                        <option value="">Kies een patiënt</option>
                        @foreach ($klanten as $id => $naam)
                            <option value="{{ $id }}" @selected((string) old('klant_id', $oud['klant_id'] ?? '') === (string) $id)>{{ $naam }}</option>
                        @endforeach
                    </select>
                    @error('klant_id')<span class="veld-fout">{{ $message }}</span>@enderror
                @endif
            </div>

            <div class="veld">
                <label for="status">Status</label>
                @if ($isWijzigen)
                    <input id="status" class="status-lezen" type="text" value="{{ $statussen[$oud['status']] ?? $oud['status'] ?? '' }}" readonly aria-readonly="true">
                @else
                    <select id="status" name="status" required>
                        @foreach ($statussen as $waarde => $label)
                            <option value="{{ $waarde }}" @selected(old('status', $oud['status'] ?? '') === $waarde)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<span class="veld-fout">{{ $message }}</span>@enderror
                @endif
            </div>

            <div class="veld veld-vol">
                <label for="opmerking">Opmerking</label>
                <textarea id="opmerking" name="opmerking" maxlength="255" rows="3">{{ old('opmerking', $oud['opmerking'] ?? '') }}</textarea>
                @error('opmerking')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="acties veld-vol">
                <button class="primair" type="submit">{{ $isWijzigen ? 'Wijzigingen opslaan' : 'Afspraak toevoegen' }}</button>
            </div>
        </form>
    </section>
</main>
<script>
    const datumVeld = document.getElementById('datum');
    const afspraakFormulier = document.querySelector('form.nieuw-afspraak');
    const medewerkerVeld = document.getElementById('medewerker_id');
    const medewerkerStatus = document.getElementById('medewerker-beschikbaarheid');
    const kwartierInMinuten = 15;
    let medewerkers = [];
    let gekozenMedewerker = null;
    let beschikbaarheidRequest = null;
    const tijdKiezers = {
        begin: {
            input: document.getElementById('tijdstip'),
            knop: document.getElementById('begintijd-knop'),
            menu: document.getElementById('begintijd-opties'),
            fout: document.querySelector('[data-tijdkiezer-fout="begin"]'),
        },
        eind: {
            input: document.getElementById('eind_tijd'),
            knop: document.getElementById('eindtijd-knop'),
            menu: document.getElementById('eindtijd-opties'),
            fout: document.querySelector('[data-tijdkiezer-fout="eind"]'),
        },
    };

    const tijdNaarMinuten = (tijd) => {
        const [uren, minuten] = tijd.split(':').map(Number);

        return uren * 60 + minuten;
    };

    const minutenNaarTijd = (minuten) => {
        const uren = Math.floor(minuten / 60);
        const resterendeMinuten = minuten % 60;

        return `${String(uren).padStart(2, '0')}:${String(resterendeMinuten).padStart(2, '0')}`;
    };

    const volgendKwartierVandaag = () => {
        const delen = new Intl.DateTimeFormat('en-GB', {
            timeZone: datumVeld.dataset.tijdzone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(new Date());
        const waarden = Object.fromEntries(delen.map(({ type, value }) => [type, value]));
        const huidigeTijdInSeconden = Number(waarden.hour) * 3600
            + Number(waarden.minute) * 60
            + Number(waarden.second);
        const volgendeKwartierInSeconden = (Math.floor(huidigeTijdInSeconden / 900) + 1) * 900;
        const uren = Math.floor(volgendeKwartierInSeconden / 3600);
        const minuten = Math.floor((volgendeKwartierInSeconden % 3600) / 60);

        return `${String(uren).padStart(2, '0')}:${String(minuten).padStart(2, '0')}`;
    };

    const vroegsteTijd = () => {
        if (afspraakFormulier.dataset.afspraakId) {
            return 8 * 60;
        }

        if (!datumVeld.value || datumVeld.value < datumVeld.dataset.vandaag) {
            return null;
        }

        return datumVeld.value === datumVeld.dataset.vandaag
            ? tijdNaarMinuten(volgendKwartierVandaag())
            : 8 * 60;
    };

    const maakKwartierOpties = (minimum, maximum, isBeschikbaar) => {
        const opties = [];

        for (let minuten = minimum; minuten <= maximum; minuten += kwartierInMinuten) {
            const tijd = minutenNaarTijd(minuten);

            opties.push({
                tijd,
                beschikbaar: isBeschikbaar(minuten),
            });
        }

        return opties;
    };

    const botstMetAfspraak = (begin, eind, medewerker = gekozenMedewerker) => medewerker.afspraken.some((afspraak) => (
        String(afspraak.medewerker_id) === String(medewerker.id)
        && begin < tijdNaarMinuten(afspraak.eind)
        && eind > tijdNaarMinuten(afspraak.begin)
    ));

    const dienstPast = (begin, eind, medewerker = gekozenMedewerker) => medewerker.diensten.some((dienst) => (
        begin >= tijdNaarMinuten(dienst.begin) && eind <= tijdNaarMinuten(dienst.eind)
    ));

    const eindtijdBeschikbaar = (begin, eind, medewerker = gekozenMedewerker) => (
        eind > begin
        && eind <= 18 * 60
        && dienstPast(begin, eind, medewerker)
        && !botstMetAfspraak(begin, eind, medewerker)
    );

    const begintijdBeschikbaar = (begin, medewerker = gekozenMedewerker) => {
        const vroegste = vroegsteTijd();

        if (!medewerker || vroegste === null || begin < vroegste || begin > 17 * 60 + 45) {
            return false;
        }

        for (let eind = begin + kwartierInMinuten; eind <= 18 * 60; eind += kwartierInMinuten) {
            if (eindtijdBeschikbaar(begin, eind, medewerker)) {
                return true;
            }
        }

        return false;
    };

    const beschikbareBegintijden = () => maakKwartierOpties(8 * 60, 17 * 60 + 45, begintijdBeschikbaar);

    const beschikbareEindtijden = () => {
        const begintijd = tijdKiezers.begin.input.value;
        const minuten = /^\d{2}:\d{2}$/.test(begintijd) ? tijdNaarMinuten(begintijd) : null;

        return maakKwartierOpties(8 * 60 + kwartierInMinuten, 18 * 60, (eind) => (
            minuten !== null && begintijdBeschikbaar(minuten) && eindtijdBeschikbaar(minuten, eind)
        ));
    };

    const optiesVoor = (naam) => naam === 'begin' ? beschikbareBegintijden() : beschikbareEindtijden();

    const stelTijdIn = (kiezer, tijd) => {
        kiezer.input.value = tijd;
        kiezer.fout.hidden = true;
        kiezer.input.removeAttribute('aria-invalid');
        kiezer.knop.removeAttribute('aria-invalid');
    };

    const medewerkerHeeftBeschikbareTijd = (medewerker) => (
        beschikbareBegintijden().some(({ tijd }) => begintijdBeschikbaar(tijdNaarMinuten(tijd), medewerker))
    );

    const werkTijdKiezersBij = () => {
        const begintijd = tijdKiezers.begin.input.value;
        const begintijdIsBeschikbaar = /^\d{2}:\d{2}$/.test(begintijd)
            && begintijdBeschikbaar(tijdNaarMinuten(begintijd));

        tijdKiezers.begin.knop.disabled = !gekozenMedewerker;
        tijdKiezers.begin.input.disabled = !gekozenMedewerker;
        tijdKiezers.eind.knop.disabled = !begintijdIsBeschikbaar;
        tijdKiezers.eind.input.disabled = !begintijdIsBeschikbaar;
    };

    const wisTijden = () => {
        Object.values(tijdKiezers).forEach((kiezer) => {
            kiezer.input.value = '';
            kiezer.fout.hidden = true;
            kiezer.input.removeAttribute('aria-invalid');
            kiezer.knop.removeAttribute('aria-invalid');
        });
    };

    const toonMedewerkerStatus = (bericht, isFout = false) => {
        medewerkerStatus.textContent = bericht;
        medewerkerStatus.classList.toggle('veld-fout', isFout);
    };

    const laadBeschikbaarheid = async (behoudOudeInvoer = false) => {
        beschikbaarheidRequest?.abort();
        gekozenMedewerker = null;
        medewerkers = [];
        sluitTijdKiezers();
        medewerkerVeld.replaceChildren(new Option('Beschikbaarheid laden...', ''));
        medewerkerVeld.disabled = true;

        if (!behoudOudeInvoer) {
            wisTijden();
        }

        werkTijdKiezersBij();

        if (!datumVeld.value) {
            medewerkerVeld.replaceChildren(new Option('Kies eerst een datum', ''));
            toonMedewerkerStatus('');

            return;
        }

        const aangevraagdeDatum = datumVeld.value;
        const controller = new AbortController();
        beschikbaarheidRequest = controller;
        toonMedewerkerStatus('Beschikbaarheid ophalen...');

        try {
            const url = new URL(afspraakFormulier.dataset.beschikbaarheidUrl, window.location.href);
            url.searchParams.set('datum', aangevraagdeDatum);
            if (afspraakFormulier.dataset.afspraakId) {
                url.searchParams.set('afspraak_id', afspraakFormulier.dataset.afspraakId);
            }

            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const antwoord = await response.json();

            if (!response.ok) {
                throw new Error(response.status === 422
                    ? (afspraakFormulier.dataset.afspraakId
                        ? 'Kies een geldige datum.'
                        : 'Kies een geldige datum vandaag of later.')
                    : antwoord.message || 'De beschikbaarheid kon niet worden opgehaald.');
            }

            if (datumVeld.value !== aangevraagdeDatum) {
                return;
            }

            medewerkers = antwoord.medewerkers.filter(medewerkerHeeftBeschikbareTijd);

            if (medewerkers.length === 0) {
                medewerkerVeld.replaceChildren(new Option('Geen medewerker beschikbaar', ''));
                toonMedewerkerStatus('Er zijn op deze datum geen medewerkers met vrije afspraaktijden.');
                return;
            }

            medewerkerVeld.replaceChildren(new Option('Kies een beschikbare medewerker', ''));

            medewerkers.forEach((medewerker) => {
                medewerkerVeld.add(new Option(medewerker.naam, String(medewerker.id)));
            });

            medewerkerVeld.disabled = false;
            toonMedewerkerStatus(`${medewerkers.length} medewerker(s) beschikbaar op deze datum.`);

            const oudeMedewerker = afspraakFormulier.dataset.oudeMedewerker;
            const medewerker = medewerkers.find((item) => String(item.id) === oudeMedewerker);

            if (behoudOudeInvoer && medewerker) {
                medewerkerVeld.value = String(medewerker.id);
                gekozenMedewerker = medewerker;
                werkTijdKiezersBij();
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            medewerkerVeld.replaceChildren(new Option('Beschikbaarheid niet geladen', ''));
            toonMedewerkerStatus(
                error instanceof Error ? error.message : 'De beschikbaarheid kon niet worden opgehaald.',
                true,
            );
        }
    };

    const sluitTijdKiezers = () => {
        Object.values(tijdKiezers).forEach((kiezer) => {
            kiezer.menu.hidden = true;
            kiezer.menu.classList.remove('boven');
            kiezer.knop.setAttribute('aria-expanded', 'false');
        });
    };

    const bouwOpties = (kiezer, tijden) => {
        kiezer.menu.replaceChildren();

        const optiesContainer = document.createElement('div');
        optiesContainer.className = 'tijdkiezer-opties';
        optiesContainer.setAttribute('role', 'presentation');

        tijden.forEach(({ tijd, beschikbaar }) => {
            const optie = document.createElement('button');
            optie.className = 'tijdkiezer-optie';
            optie.type = 'button';
            optie.setAttribute('role', 'option');
            optie.setAttribute('aria-selected', String(kiezer.input.value === tijd));
            optie.setAttribute('aria-disabled', String(!beschikbaar));
            optie.disabled = !beschikbaar;
            optie.dataset.tijd = tijd;
            optie.textContent = tijd;
            optiesContainer.append(optie);
        });

        kiezer.menu.append(optiesContainer);
    };

    const openTijdkiezer = (naam) => {
        const kiezer = tijdKiezers[naam];

        werkTijdKiezersBij();

        if (kiezer.knop.disabled) {
            sluitTijdKiezers();
            return;
        }

        if (kiezer.knop.getAttribute('aria-expanded') === 'true') {
            sluitTijdKiezers();
            return;
        }

        sluitTijdKiezers();
        bouwOpties(kiezer, optiesVoor(naam));
        kiezer.menu.hidden = false;
        kiezer.menu.style.maxHeight = '';
        kiezer.menu.querySelector('.tijdkiezer-opties').style.maxHeight = '';
        kiezer.knop.setAttribute('aria-expanded', 'true');

        const ruimteOnder = window.innerHeight - kiezer.knop.getBoundingClientRect().bottom;
        const ruimteBoven = kiezer.knop.getBoundingClientRect().top;

        kiezer.menu.classList.toggle('boven', ruimteOnder < kiezer.menu.scrollHeight + 12 && ruimteBoven > ruimteOnder);
        const beschikbareRuimte = Math.max(72, Math.min(
            248,
            (kiezer.menu.classList.contains('boven') ? ruimteBoven : ruimteOnder) - 12,
        ));
        kiezer.menu.style.maxHeight = `${beschikbareRuimte}px`;
        kiezer.menu.querySelector('.tijdkiezer-opties').style.maxHeight = `${Math.max(48, beschikbareRuimte - 18)}px`;

        const opties = [...kiezer.menu.querySelectorAll('[data-tijd]')];
        const geselecteerdeOptie = opties.find((optie) => (
            optie.dataset.tijd === kiezer.input.value && !optie.disabled
        ));

        (geselecteerdeOptie || opties.find((optie) => !optie.disabled))?.focus();
    };

    Object.entries(tijdKiezers).forEach(([naam, kiezer]) => {
        kiezer.knop.addEventListener('click', () => openTijdkiezer(naam));
        kiezer.input.addEventListener('input', () => {
            kiezer.fout.hidden = true;
            kiezer.input.removeAttribute('aria-invalid');
            kiezer.knop.removeAttribute('aria-invalid');

            if (naam === 'begin') {
                tijdKiezers.eind.input.value = '';
                tijdKiezers.eind.fout.hidden = true;
                sluitTijdKiezers();
            }

            werkTijdKiezersBij();
        });

        kiezer.menu.addEventListener('click', (event) => {
            const optie = event.target.closest('[data-tijd]');

            if (!optie || optie.disabled) {
                return;
            }

            stelTijdIn(kiezer, optie.dataset.tijd);
            sluitTijdKiezers();

            if (naam === 'begin') {
                tijdKiezers.eind.input.value = '';
                tijdKiezers.eind.fout.hidden = true;
            }

            werkTijdKiezersBij();
            kiezer.knop.focus();
        });

        kiezer.menu.addEventListener('keydown', (event) => {
            const opties = [...kiezer.menu.querySelectorAll('[data-tijd]:not(:disabled)')];
            const huidigIndex = opties.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                sluitTijdKiezers();
                kiezer.knop.focus();
                return;
            }

            const stap = event.key === 'ArrowDown' || event.key === 'ArrowRight'
                ? (event.key === 'ArrowDown' ? 3 : 1)
                : event.key === 'ArrowUp' || event.key === 'ArrowLeft'
                    ? (event.key === 'ArrowUp' ? -3 : -1)
                    : 0;

            if (stap !== 0) {
                event.preventDefault();
                opties[Math.max(0, Math.min(opties.length - 1, huidigIndex + stap))]?.focus();
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                opties[event.key === 'Home' ? 0 : opties.length - 1]?.focus();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.tijdkiezer')) {
            sluitTijdKiezers();
        }
    });

    medewerkerVeld.addEventListener('change', () => {
        gekozenMedewerker = medewerkers.find((medewerker) => (
            String(medewerker.id) === medewerkerVeld.value
        )) || null;
        afspraakFormulier.dataset.oudeMedewerker = medewerkerVeld.value;
        wisTijden();
        werkTijdKiezersBij();
    });

    datumVeld.addEventListener('change', () => {
        sluitTijdKiezers();
        afspraakFormulier.dataset.oudeMedewerker = '';
        laadBeschikbaarheid();
    });

    afspraakFormulier.addEventListener('submit', (event) => {
        const ontbrekendeKiezer = [
            { kiezer: tijdKiezers.begin, opties: beschikbareBegintijden(), naam: 'begin' },
            { kiezer: tijdKiezers.eind, opties: beschikbareEindtijden(), naam: 'eind' },
        ].find(({ kiezer, opties }) => !opties.some((optie) => (
            optie.tijd === kiezer.input.value && optie.beschikbaar
        )));

        if (!ontbrekendeKiezer) {
            return;
        }

        event.preventDefault();
        ontbrekendeKiezer.kiezer.fout.textContent = ontbrekendeKiezer.naam === 'begin'
            ? 'Kies een geldige begintijd.'
            : 'Kies een eindtijd na de begintijd.';
        ontbrekendeKiezer.kiezer.fout.hidden = false;
        ontbrekendeKiezer.kiezer.input.setAttribute('aria-invalid', 'true');
        ontbrekendeKiezer.kiezer.knop.setAttribute('aria-invalid', 'true');
        ontbrekendeKiezer.kiezer.input.focus();
    });

    if (datumVeld.value) {
        laadBeschikbaarheid(true);
    } else {
        werkTijdKiezersBij();
    }
</script>
</body>
</html>
