<?php

namespace App\Providers\Dashboard;

use App\Models\Afspraak as AfspraakModel;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use PDOException;

class Afspraak
{
    public const FOUTMELDING = 'Er zijn momenteel geen afspraak beschikbaar';

    public function weergave(Request $request): View
    {
        $nu = now();
        $query = AfspraakModel::query()
            ->join('medewerkers', 'afspraken.medewerker_id', '=', 'medewerkers.id')
            ->join('gebruikers as medewerker_gebruikers', 'medewerkers.gebruiker_id', '=', 'medewerker_gebruikers.id')
            ->join('patienten', 'afspraken.patient_id', '=', 'patienten.id')
            ->join('gebruikers as patient_gebruikers', 'patienten.gebruiker_id', '=', 'patient_gebruikers.id')
            ->select([
                'afspraken.id',
                'afspraken.start_tijd',
                'afspraken.eind_tijd',
                'afspraken.status',
                'afspraken.opmerking',
                'medewerker_gebruikers.voornaam as medewerker_voornaam',
                'medewerker_gebruikers.tussenvoegsel as medewerker_tussenvoegsel',
                'medewerker_gebruikers.achternaam as medewerker_achternaam',
                'patient_gebruikers.voornaam as patient_voornaam',
                'patient_gebruikers.tussenvoegsel as patient_tussenvoegsel',
                'patient_gebruikers.achternaam as patient_achternaam',
            ])
            ->where('afspraken.start_tijd', '>=', $nu)
            ->where('afspraken.start_tijd', '<=', $nu->copy()->endOfDay())
            ->whereNotIn('afspraken.status', ['geannuleerd', 'afgerond'])
            ->orderBy('afspraken.start_tijd')
            ->orderBy('afspraken.id');

        $user = $request->user();
        $role = $user instanceof User ? $user->role?->name : null;
        $isPatient = false;

        if ($user instanceof User && $role === 'patient') {
            $isPatient = true;
            $query->where('patienten.gebruiker_id', $user->getKey())->limit(1);
        } elseif ($user instanceof User && in_array($role, ['tandarts', 'mondhygienist', 'assistent'], true)) {
            $query->where('medewerkers.gebruiker_id', $user->getKey());
        } elseif ($role !== 'admin') {
            $query->whereIn('afspraken.id', []);
        }

        $foutmelding = null;

        try {
            $appointmentsToday = $query
                ->get()
                ->map(fn (AfspraakModel $afspraak): array => [
                    'id' => (int) $afspraak->id,
                    'start_tijd' => $afspraak->start_tijd,
                    'eind_tijd' => $afspraak->eind_tijd,
                    'opmerking' => $afspraak->opmerking,
                    'patient' => $this->volledigeNaam(
                        $afspraak->patient_voornaam,
                        $afspraak->patient_tussenvoegsel,
                        $afspraak->patient_achternaam,
                    ),
                    'medewerker' => $this->volledigeNaam(
                        $afspraak->medewerker_voornaam,
                        $afspraak->medewerker_tussenvoegsel,
                        $afspraak->medewerker_achternaam,
                    ),
                    'status' => AfspraakModel::STATUSSEN[$afspraak->status] ?? (string) $afspraak->status,
                ]);
        } catch (PDOException $exception) {
            report($exception);

            $appointmentsToday = collect();
            $foutmelding = self::FOUTMELDING;
        }

        return view('dashboard', [
            'appointmentsToday' => $appointmentsToday,
            'foutmelding' => $foutmelding,
            'isPatient' => $isPatient,
            'today' => $nu,
        ]);
    }

    private function volledigeNaam(?string $voornaam, ?string $tussenvoegsel, ?string $achternaam): string
    {
        return collect([$voornaam, $tussenvoegsel, $achternaam])
            ->filter(fn (?string $deel): bool => filled($deel))
            ->implode(' ');
    }
}
