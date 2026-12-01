<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mijn agenda | SmilePro</title>
    <style>
        body { margin: 0; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 980px; margin: 3rem auto; padding: 0 1rem; }
        a { color: #0369a1; }
        h1 { margin-bottom: .25rem; }
        .period { color: #475569; }
        nav { display: flex; flex-wrap: wrap; gap: .5rem; margin: 1rem 0; }
        nav a { padding: .4rem .65rem; border: 1px solid #cbd5e1; border-radius: 8px; background: white; }
        nav a[aria-current] { background: #e0f2fe; }
        section { margin-bottom: .75rem; padding: 1rem 1.25rem; border: 1px solid #e2e8f0; border-radius: 12px; background: white; }
        h2 { margin: 0; font-size: 1.1rem; }
        .appointments { margin: .5rem 0 0; padding: 0; list-style: none; }
        .appointments li { display: flex; flex-wrap: wrap; gap: .25rem 1rem; padding: .65rem 0; }
        .appointments li + li { border-top: 1px solid #e2e8f0; }
        .empty { margin: .5rem 0 0; color: #475569; }
        .error { color: #991b1b; }
        .colleagues a { display: inline-block; margin: .5rem .5rem 0 0; padding: .5rem .8rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <a href="{{ route('dashboard') }}">Terug naar dashboard</a>
    <h1>Mijn agenda</h1>
    <p class="period">{{ $start->format('d-m-Y') }}@if ($mode === 'week') t/m {{ $end->subDay()->format('d-m-Y') }}@endif</p>

    @if ($errors->any())
        <ul class="error" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <nav aria-label="Agendaweergave">
        <a href="{{ route('agenda.index', ['date' => $selectedDate->toDateString(), 'view' => 'day']) }}"
            @if ($mode === 'day') aria-current="page" @endif>Dag</a>
        <a href="{{ route('agenda.index', ['date' => $selectedDate->toDateString(), 'view' => 'week']) }}"
            @if ($mode === 'week') aria-current="page" @endif>Week</a>
    </nav>
    <nav aria-label="Agendaperiode">
        <a href="{{ route('agenda.index', ['date' => $previousDate->toDateString(), 'view' => $mode]) }}">
            {{ $mode === 'week' ? 'Vorige week' : 'Vorige dag' }}
        </a>
        <a href="{{ route('agenda.index', ['view' => $mode]) }}">{{ $mode === 'week' ? 'Deze week' : 'Vandaag' }}</a>
        <a href="{{ route('agenda.index', ['date' => $nextDate->toDateString(), 'view' => $mode]) }}">
            {{ $mode === 'week' ? 'Volgende week' : 'Volgende dag' }}
        </a>
    </nav>

    @if ($colleagues->isNotEmpty())
        <section class="colleagues" aria-labelledby="colleagues-title">
            <h2 id="colleagues-title">Agenda van een collega</h2>
            @foreach ($colleagues as $colleague)
                <a href="{{ route('agenda.index', ['employeeId' => $colleague->id]) }}">{{ $colleague->user->name }}</a>
            @endforeach
        </section>
    @endif

    @foreach ($days as $day)
        <section>
            <h2>
                @if ($mode === 'week')
                    <a href="{{ route('agenda.index', ['date' => $day->toDateString(), 'view' => 'day']) }}">
                        {{ ucfirst($day->locale('nl')->isoFormat('dddd D MMMM')) }}
                    </a>
                @else
                    {{ ucfirst($day->locale('nl')->isoFormat('dddd D MMMM')) }}
                @endif
            </h2>

            @if ($appointmentsByDay->has($day->toDateString()))
                <ul class="appointments">
                    @foreach ($appointmentsByDay->get($day->toDateString()) as $appointment)
                        <li>
                            <span>{{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}</span>
                            <strong>{{ $appointment->patient->user->name }}</strong>
                            <span>{{ $appointment->treatment->name }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Geen afspraken.</p>
            @endif
        </section>
    @endforeach
</main>
</body>
</html>
