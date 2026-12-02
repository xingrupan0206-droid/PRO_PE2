<nav class="hoofd-navigatie" aria-label="Hoofdnavigatie" style="flex-wrap: wrap;">
    @can('view-appointment-overview')
        <a
            class="overzicht-link"
            href="{{ route('afspraken.overzicht') }}"
            @if (request()->routeIs('afspraken.*')) aria-current="page" @endif
        >Afsprakenoverzicht</a>
    @endcan
    @if (auth()->user()?->isStaff() && Route::has('patients.index'))
        <a
            class="overzicht-link"
            href="{{ route('patients.index') }}"
            @if (request()->routeIs('patients.*')) aria-current="page" @endif
        >Patiënten</a>
    @endif
    @if (auth()->user()?->isStaff() && Route::has('invoices.index'))
        <a
            class="overzicht-link"
            href="{{ route('invoices.index') }}"
            @if (request()->routeIs('invoices.*')) aria-current="page" @endif
        >Facturen</a>
    @endif
</nav>
