<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Annuleren
{
    public function verwerk(Request $request, string $afspraakId): RedirectResponse
    {
        $parameters = array_filter(
            $request->only(['week', 'datum', 'status', 'medewerker']),
            fn ($value): bool => is_string($value) && $value !== '',
        );
        $terugNaarOverzicht = redirect()->route('afspraken.overzicht', $parameters);

        $aantalBijgewerkt = DB::table('afspraken')
            ->where('id', $afspraakId)
            ->update(['status' => 'geannuleerd']);

        if ($aantalBijgewerkt === 0 && ! Afspraak::whereKey($afspraakId)->exists()) {
            return $terugNaarOverzicht->with('melding', 'Afspraak niet gevonden');
        }

        return $terugNaarOverzicht->with('melding', 'Afspraak Geannuleerd');
    }
}
