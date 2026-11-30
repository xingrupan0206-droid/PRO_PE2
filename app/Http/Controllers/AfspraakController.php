<?php

namespace App\Http\Controllers;

use App\Models\Afspraak;
use App\Providers\Afspraak\Annuleren;
use App\Providers\Afspraak\Overzicht;
use App\Providers\Afspraak\Toevoegen;
use App\Providers\Afspraak\Verwijderen;
use App\Providers\Afspraak\Wijzigen;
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

    public function edit(Afspraak $afspraak, Wijzigen $wijzigen, Toevoegen $toevoegen): View
    {
        return $wijzigen->formulier($afspraak, $toevoegen);
    }

    public function availability(Request $request, Toevoegen $toevoegen): JsonResponse
    {
        return $toevoegen->beschikbaarheid($request);
    }

    public function store(Request $request, Toevoegen $toevoegen): View|RedirectResponse
    {
        return $toevoegen->verwerk($request);
    }

    public function update(Request $request, string $afspraak, Wijzigen $wijzigen): View|RedirectResponse
    {
        return $wijzigen->verwerk($request, $afspraak);
    }

    public function cancel(Request $request, string $afspraak, Annuleren $annuleren): RedirectResponse
    {
        return $annuleren->verwerk($request, $afspraak);
    }

    public function destroy(Request $request, string $afspraak, Verwijderen $verwijderen): RedirectResponse
    {
        return $verwijderen->verwijder($request, $afspraak);
    }
}
