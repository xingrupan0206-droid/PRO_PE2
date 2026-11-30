<?php

namespace App\Http\Controllers;

use App\Providers\Afspraak\Overzicht;
use App\Providers\Afspraak\Toevoegen;
use App\Providers\Afspraak\Verwijderen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AfspraakController extends Controller
{
    public function index(Request $request, Overzicht $overzicht): View
    {
        return $overzicht->weergave($request);
    }

    public function create(Toevoegen $toevoegen): View
    {
        return $toevoegen->formulier();
    }

    public function availability(Request $request, Toevoegen $toevoegen): JsonResponse
    {
        return $toevoegen->beschikbaarheid($request);
    }

    public function store(Request $request, Toevoegen $toevoegen): View|RedirectResponse
    {
        return $toevoegen->verwerk($request);
    }

    public function destroy(Request $request, string $afspraak, Verwijderen $verwijderen): RedirectResponse
    {
        return $verwijderen->verwijder($request, $afspraak);
    }
}
