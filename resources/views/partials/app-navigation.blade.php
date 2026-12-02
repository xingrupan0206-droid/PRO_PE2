<nav class="hoofd-navigatie" aria-label="Hoofdnavigatie">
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
</nav>
