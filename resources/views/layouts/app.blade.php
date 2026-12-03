<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @include('layouts.styles')
    @stack('styles')
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}">SmilePro</a>

    @auth
        @include('partials.app-navigation')
        <a class="dashboard-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
        @if (auth()->user()->employee && Route::has('agenda.index'))
            <a class="dashboard-link" href="{{ route('agenda.index') }}" @if (request()->routeIs('agenda.*')) aria-current="page" @endif>Mijn agenda</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="uitlog-knop" type="submit">Uitloggen</button>
        </form>
    @else
        <nav class="hoofd-navigatie" aria-label="Account">
            <a class="overzicht-link" href="{{ route('login') }}">Inloggen</a>
            @if (Route::has('register'))
                <a class="overzicht-link" href="{{ route('register') }}">Registreren</a>
            @endif
        </nav>
    @endauth
</header>

<main class="page">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
