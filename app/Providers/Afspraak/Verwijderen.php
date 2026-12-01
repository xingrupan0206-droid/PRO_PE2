<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Verwijderen
{
    public function verwijder(Request $request, string $afspraakId): RedirectResponse
    {
        $parameters = array_filter(
            $request->only(['week', 'datum', 'status', 'medewerker']),
            fn ($value): bool => is_string($value) && $value !== '',
        );

        $terugNaarOverzicht = redirect()->route('afspraken.overzicht', $parameters);
        $afspraak = Afspraak::find($afspraakId);

        if ($afspraak === null) {
            return $terugNaarOverzicht->with('melding', 'Geen afspraak gevonden');
        }

        $afspraak->delete();

        return $terugNaarOverzicht->with('melding', 'Afspraak Verwijderd');
    }
}
