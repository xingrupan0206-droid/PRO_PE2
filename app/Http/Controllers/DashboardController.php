<?php

namespace App\Http\Controllers;

use App\Providers\Dashboard\Afspraak;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, Afspraak $afspraak): View
    {
        return $afspraak->weergave($request);
    }
}
