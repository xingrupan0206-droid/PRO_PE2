<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Geen toegang (403) | SmilePro</title>
</head>
<body>
<main>
    <h1>Geen toegang (403)</h1>
    <p>{{ $exception->getMessage() ?: 'Je hebt geen toegang tot deze pagina.' }}</p>
    <a href="{{ auth()->check() ? route('dashboard') : route('home') }}">Terug naar het overzicht</a>
</main>
</body>
</html>
