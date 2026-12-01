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
        header form { margin: 0; }
        .hoofd-navigatie { display: flex; flex: 1; align-items: center; justify-content: flex-start; gap: 8px; }
        .hoofd-navigatie a { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; font-weight: 700; text-decoration: none; }
        .dashboard-link { display: inline-flex; min-height: 40px; align-items: center; padding: 8px 12px; border-radius: 8px; background: #0369a1; color: white; font-weight: 700; text-decoration: none; }
        .dashboard-link:hover, .dashboard-link[aria-current="page"] { background: #075985; }
        .overzicht-link { color: #334155; }
        .overzicht-link:hover, .overzicht-link[aria-current="page"] { background: #e0f2fe; color: #075985; }
        button { padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; font: inherit; cursor: pointer; }
        main { display: grid; max-width: 1040px; gap: 20px; margin: 48px auto; padding: 0 24px; }
        section { padding: 28px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 8px; font-size: 1.8rem; }
        p { margin: 0; color: #475569; }
        h2 { margin: 0; font-size: 1.25rem; }
        .afspraken-kop { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 18px; }
        .afspraken-kop p { margin-top: 4px; }
        .afspraken-lijst { display: grid; gap: 10px; }
        .afspraak-kaart { display: flex; width: 100%; justify-content: space-between; align-items: center; gap: 18px; padding: 16px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; color: inherit; font: inherit; text-align: left; cursor: pointer; }
        .afspraak-kaart:hover { border-color: #7dd3fc; background: #f0f9ff; }
        .afspraak-kaart h3 { margin: 0 0 3px; font-size: 1rem; }
        .afspraak-kaart p { font-size: .9rem; }
        .afspraak-tijd { min-width: 105px; color: #0f172a; font-weight: 700; font-variant-numeric: tabular-nums; }
        .afspraak-status { padding: 4px 9px; border-radius: 999px; background: #e0f2fe; color: #075985; font-size: .8rem; font-weight: 700; }
        .geen-afspraken { padding: 16px; border-radius: 10px; background: #f8fafc; }
        .fout { padding: 14px 16px; border: 1px solid #fecaca; border-radius: 10px; background: #fef2f2; color: #991b1b; }
        .dashboard-acties { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
        .dashboard-knop { display: inline-flex; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; background: white; color: #0369a1; font-weight: 700; text-decoration: none; }
        .dashboard-knop:hover { border-color: #7dd3fc; background: #f0f9ff; }
        .dashboard-knop-primair { border-color: #0284c7; background: #0284c7; color: white; }
        .dashboard-knop-primair:hover { border-color: #0369a1; background: #0369a1; }
        .afspraak-popup { width: min(440px, calc(100% - 32px)); max-width: 440px; padding: 24px; border: 1px solid #e2e8f0; border-radius: 14px; color: #0f172a; box-shadow: 0 24px 60px rgb(15 23 42 / 25%); }
        .afspraak-popup::backdrop { background: rgb(15 23 42 / 55%); }
        .afspraak-popup-kop { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 20px; }
        .afspraak-popup-kop h2 { margin-top: 4px; }
        .afspraak-popup-kop form { margin: 0; }
        .afspraak-popup-sluiten { padding: 2px 10px; font-size: 1.5rem; line-height: 1.2; }
        .afspraak-popup dl { display: grid; grid-template-columns: minmax(100px, 1fr) 2fr; gap: 8px 14px; margin: 0; }
        .afspraak-popup dt { color: #64748b; font-size: .85rem; }
        .afspraak-popup dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        .afspraak-popup-acties { display: flex; justify-content: flex-end; margin-top: 22px; }
        @media (max-width: 560px) {
            header { flex-wrap: wrap; padding: 12px 16px; }
            .hoofd-navigatie { order: 3; flex-basis: 100%; justify-content: flex-start; }
            main { margin: 28px auto; }
            section { padding: 20px; }
            .afspraak-kaart { flex-wrap: wrap; }
            .afspraak-popup { padding: 20px; }
        }
    </style>
</head>
<body>
<header>
    <strong>SmilePro</strong>
    @include('partials.app-navigation')
    <a class="dashboard-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
    @if (auth()->user()->employee)
        <a class="dashboard-link" href="{{ route('agenda.index') }}">Mijn agenda</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Uitloggen</button>
    </form>
</header>
<main>
    <section>
        <h1>Welkom, {{ auth()->user()->name }}</h1>
        <p>Je bent ingelogd als {{ auth()->user()->role?->name ?? 'gebruiker' }}.</p>
        @if (auth()->user()->isStaff())
            <div class="dashboard-acties" aria-label="Praktijkoverzichten">
                <a class="dashboard-knop" href="{{ route('patients.index') }}">Patiënten bekijken</a>
                <a class="dashboard-knop" href="{{ route('invoices.index') }}">Facturen bekijken</a>
                @if (auth()->user()->hasRole('admin'))
                    <a class="dashboard-knop" href="{{ route('employees.index') }}">Medewerkers bekijken</a>
                @endif
            </div>
        @endif
    </section>

    <section>
        <div class="afspraken-kop">
            <div>
                <h2>{{ $isPatient ? 'Jouw aankomende afspraak' : 'Aankomende afspraken' }}</h2>
                <p>Vandaag · {{ $today->format('d-m-Y') }}</p>
            </div>
        </div>

        <div class="afspraken-lijst">
            @if ($foutmelding)
                <p class="fout" role="alert">{{ $foutmelding }}</p>
            @else
                @forelse ($appointmentsToday as $afspraak)
                    <button class="afspraak-kaart" type="button" data-dashboard-afspraak="dashboard-afspraak-{{ $afspraak['id'] }}" aria-haspopup="dialog">
                        <div>
                            <h3>{{ $isPatient ? 'Jouw afspraak' : $afspraak['patient'] }}</h3>
                            <p>Medewerker: {{ $afspraak['medewerker'] }}</p>
                        </div>
                        <p class="afspraak-tijd">
                            {{ $afspraak['start_tijd']->format('H:i') }}@if ($afspraak['eind_tijd'])&ndash;{{ $afspraak['eind_tijd']->format('H:i') }}@endif
                        </p>
                        <span class="afspraak-status">{{ ucfirst($afspraak['status']) }}</span>
                    </button>
                    <dialog class="afspraak-popup" id="dashboard-afspraak-{{ $afspraak['id'] }}" aria-labelledby="dashboard-afspraak-titel-{{ $afspraak['id'] }}">
                        <div class="afspraak-popup-kop">
                            <div>
                                <span>{{ $afspraak['start_tijd']->format('d-m-Y') }} · {{ $afspraak['start_tijd']->format('H:i') }}@if ($afspraak['eind_tijd'])&ndash;{{ $afspraak['eind_tijd']->format('H:i') }}@endif</span>
                                <h2 id="dashboard-afspraak-titel-{{ $afspraak['id'] }}">Afspraakgegevens</h2>
                            </div>
                            <form method="dialog">
                                <button class="afspraak-popup-sluiten" type="submit" aria-label="Sluiten">&times;</button>
                            </form>
                        </div>
                        <dl>
                            <dt>Datum</dt>
                            <dd>{{ $afspraak['start_tijd']->format('d-m-Y') }}</dd>
                            <dt>Tijd</dt>
                            <dd>{{ $afspraak['start_tijd']->format('H:i') }}@if ($afspraak['eind_tijd'])&ndash;{{ $afspraak['eind_tijd']->format('H:i') }}@endif</dd>
                            <dt>Medewerker</dt>
                            <dd>{{ $afspraak['medewerker'] }}</dd>
                            <dt>Patiënt</dt>
                            <dd>{{ $afspraak['patient'] }}</dd>
                            <dt>Status</dt>
                            <dd>{{ ucfirst($afspraak['status']) }}</dd>
                            @if ($afspraak['opmerking'])
                                <dt>Opmerking</dt>
                                <dd>{{ $afspraak['opmerking'] }}</dd>
                            @endif
                        </dl>
                        <div class="afspraak-popup-acties">
                            <form method="dialog">
                                <button type="submit">Sluiten</button>
                            </form>
                        </div>
                    </dialog>
                @empty
                    <p class="geen-afspraken">Er zijn vandaag geen aankomende afspraken.</p>
                @endforelse
            @endif
        </div>

        <div class="dashboard-acties">
            @can('add-appointment')
                <a class="dashboard-knop dashboard-knop-primair" href="{{ route('afspraken.create') }}">Afspraak toevoegen</a>
            @endcan
            @can('view-appointment-overview')
                <a class="dashboard-knop" href="{{ route('afspraken.overzicht') }}">Alle afspraken</a>
            @endcan
        </div>
    </section>
</main>
<script>
    document.querySelectorAll('[data-dashboard-afspraak]').forEach((knop) => {
        knop.addEventListener('click', () => {
            const afspraak = document.getElementById(knop.dataset.dashboardAfspraak);

            if (afspraak instanceof HTMLDialogElement) {
                afspraak.showModal();
            }
        });
    });
</script>
</body>
</html>
