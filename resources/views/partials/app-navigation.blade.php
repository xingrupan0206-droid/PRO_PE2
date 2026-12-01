<nav class="hoofd-navigatie" aria-label="Hoofdnavigatie">
    @can('view-appointment-overview')
        <a
            class="overzicht-link"
            href="{{ route('afspraken.overzicht') }}"
            @if (request()->routeIs('afspraken.*')) aria-current="page" @endif
        >Afsprakenoverzicht</a>
    @endcan
</nav>
