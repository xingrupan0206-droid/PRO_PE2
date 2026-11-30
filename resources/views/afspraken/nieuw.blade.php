<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nieuwe afspraak | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 16px max(24px, calc((100% - 720px) / 2)); background: white; border-bottom: 1px solid #e2e8f0; }
        header strong { color: #0369a1; font-size: 1.2rem; }
        header form { margin: 0; }
        a { color: #0369a1; }
        button { padding: 10px 16px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; cursor: pointer; }
        main { max-width: 720px; margin: 48px auto; padding: 0 24px; }
        section { padding: 28px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 8px; font-size: 1.8rem; }
        p { margin: 0; color: #475569; }
        .terug { display: inline-block; margin-bottom: 20px; }
        .fout { margin: 16px 0 0; padding: 14px 16px; border: 1px solid #fecaca; border-radius: 8px; background: #fef2f2; color: #991b1b; }
        form.nieuw-afspraak { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-top: 24px; }
        .veld { display: flex; flex-direction: column; gap: 6px; }
        .veld-vol { grid-column: 1 / -1; }
        label { font-size: .85rem; font-weight: 700; color: #334155; }
        input, select { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; }
        input:focus, select:focus { outline: 2px solid #38bdf8; outline-offset: 1px; border-color: #0284c7; }
        .veld-fout { color: #b91c1c; font-size: .8rem; }
        .acties { display: flex; justify-content: flex-end; gap: 12px; margin-top: 8px; }
        .primair { border-color: #0284c7; background: #0284c7; color: white; font-weight: 700; }
        .primair:hover { background: #0369a1; }
        @media (max-width: 600px) { form.nieuw-afspraak { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <strong>SmilePro</strong>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Uitloggen</button>
    </form>
</header>
<main>
    <a class="terug" href="{{ route('afspraken.overzicht') }}">&larr; Terug naar afsprakenoverzicht</a>

    <section>
        <h1>Nieuwe afspraak toevoegen</h1>
        <p>Vul de gegevens in om een afspraak in te plannen.</p>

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

        <form class="nieuw-afspraak" method="POST" action="{{ route('afspraken.store') }}">
            @csrf

            <div class="veld">
                <label for="datum">Datum</label>
                <input id="datum" type="date" name="datum" value="{{ old('datum', $oud['datum'] ?? '') }}" required>
                @error('datum')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="veld">
                <label for="tijdstip">Tijdstip</label>
                <input id="tijdstip" type="time" name="tijdstip" value="{{ old('tijdstip', $oud['tijdstip'] ?? '') }}" required>
                @error('tijdstip')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="veld">
                <label for="medewerker_id">Medewerker</label>
                <select id="medewerker_id" name="medewerker_id" required>
                    <option value="">Kies een medewerker</option>
                    @foreach ($medewerkers as $id => $naam)
                        <option value="{{ $id }}" @selected((string) old('medewerker_id', $oud['medewerker_id'] ?? '') === (string) $id)>{{ $naam }}</option>
                    @endforeach
                </select>
                @error('medewerker_id')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="veld">
                <label for="klant_id">Klant</label>
                <select id="klant_id" name="klant_id" required>
                    <option value="">Kies een klant</option>
                    @foreach ($klanten as $id => $naam)
                        <option value="{{ $id }}" @selected((string) old('klant_id', $oud['klant_id'] ?? '') === (string) $id)>{{ $naam }}</option>
                    @endforeach
                </select>
                @error('klant_id')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="veld veld-vol">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    @foreach ($statussen as $waarde => $label)
                        <option value="{{ $waarde }}" @selected(old('status', $oud['status'] ?? '') === $waarde)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')<span class="veld-fout">{{ $message }}</span>@enderror
            </div>

            <div class="acties veld-vol">
                <button class="primair" type="submit">Afspraak toevoegen</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
