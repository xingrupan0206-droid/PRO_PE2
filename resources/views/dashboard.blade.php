@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="card">
        <h1>Dashboard</h1>
        <p class="lead">Welkom, {{ auth()->user()->hasRole('admin') ? 'King Mohamed' : auth()->user()->name }}. Je bent ingelogd als {{ auth()->user()->role?->name ?? 'gebruiker' }}.</p>
    </section>

    @if (auth()->user()->isStaff())
        <section class="card" aria-labelledby="practice-overviews">
            <h2 id="practice-overviews">Praktijkoverzichten</h2>
            <div class="toolbar">
                <a class="btn" href="{{ route('patients.index') }}">Patiënten bekijken</a>
                <a class="btn" href="{{ route('invoices.index') }}">Facturen bekijken</a>
            </div>
        </section>
    @endif
@endsection
