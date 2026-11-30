<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Medewerkeroverzicht | SmilePro</title>
    <style>
        body { margin: 0; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 980px; margin: 3rem auto; padding: 0 1rem; }
        a { color: #0369a1; }
        section { margin-top: 1rem; padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
        h1 { margin: 0 0 1rem; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .75rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; }
        td { overflow-wrap: anywhere; }
    </style>
</head>
<body>
<main>
    <a href="{{ route('dashboard') }}">Terug naar dashboard</a>
    <section aria-labelledby="employees-title">
        <h1 id="employees-title">Medewerkeroverzicht</h1>

        @if ($employees->isEmpty())
            <p>Er zijn nog geen medewerkers.</p>
        @else
            <div class="table-wrap">
                <table aria-labelledby="employees-title">
                    <thead>
                        <tr>
                            <th scope="col">Naam</th>
                            <th scope="col">Functie</th>
                            <th scope="col">E-mailadres</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr>
                                <td>{{ $employee->user->name }}</td>
                                <td>{{ $employee->function === 'mondhygienist' ? 'Mondhygiënist' : ucfirst($employee->function) }}</td>
                                <td>{{ $employee->user->email }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
</body>
</html>
