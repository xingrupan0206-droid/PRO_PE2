<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\ConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Toevoegen
{
    public const FOUTMELDING = 'De afspraak kon niet worden toegevoegd. Probeer het later opnieuw.';

    private const STANDAARD_BEHANDELING_ID = 1;

    private const DUUR_IN_MINUTEN = 30;

    private ?string $verbinding = null;

    public function formulier(): View
    {
        try {
            return view('afspraken.nieuw', [
                'medewerkers' => $this->medewerkers(),
                'klanten' => $this->klanten(),
                'statussen' => Afspraak::STATUSSEN,
                'foutmelding' => null,
                'oud' => [],
            ]);
        } catch (QueryException|ConnectionException $exception) {
            report($exception);

            return view('afspraken.nieuw', self::foutData());
        }
    }

    public function verwerk(Request $request): View|RedirectResponse
    {
        try {
            $gegevens = $request->validate([
                'datum' => ['required', 'date'],
                'tijdstip' => ['required', 'date_format:H:i'],
                'medewerker_id' => ['required', 'integer', 'exists:medewerkers,id'],
                'klant_id' => ['required', 'integer', 'exists:patienten,id'],
                'status' => ['required', 'in:'.implode(',', array_keys(Afspraak::STATUSSEN))],
            ]);

            $startTijd = Carbon::parse($gegevens['datum'].' '.$gegevens['tijdstip']);

            Afspraak::on($this->verbinding)->create([
                'patient_id' => $gegevens['klant_id'],
                'medewerker_id' => $gegevens['medewerker_id'],
                'behandeling_id' => self::STANDAARD_BEHANDELING_ID,
                'start_tijd' => $startTijd,
                'eind_tijd' => $startTijd->copy()->addMinutes(self::DUUR_IN_MINUTEN),
                'status' => $gegevens['status'],
            ]);

            return redirect()->route('afspraken.overzicht', [
                'week' => $startTijd->isoWeekYear().'-W'.str_pad((string) $startTijd->isoWeek(), 2, '0', STR_PAD_LEFT),
            ]);
        } catch (QueryException|ConnectionException $exception) {
            report($exception);

            return view('afspraken.nieuw', array_merge(self::foutData(), [
                'oud' => $request->only(['datum', 'tijdstip', 'medewerker_id', 'klant_id', 'status']),
            ]));
        }
    }

    /**
     * @return array{medewerkers: Collection<int|string, string>, klanten: Collection<int|string, string>, statussen: array<string, string>, foutmelding: string, oud: array<string, mixed>}
     */
    public static function foutData(): array
    {
        return [
            'medewerkers' => collect(),
            'klanten' => collect(),
            'statussen' => Afspraak::STATUSSEN,
            'foutmelding' => self::FOUTMELDING,
            'oud' => [],
        ];
    }

    public function opVerbinding(?string $verbinding): static
    {
        $this->verbinding = $verbinding;

        return $this;
    }

    /**
     * @return Collection<int|string, string>
     */
    private function medewerkers(): Collection
    {
        return DB::connection($this->verbinding)
            ->table('medewerkers')
            ->join('gebruikers as medewerker_gebruikers', 'medewerkers.gebruiker_id', '=', 'medewerker_gebruikers.id')
            ->select([
                'medewerkers.id as id',
                'medewerker_gebruikers.voornaam as voornaam',
                'medewerker_gebruikers.tussenvoegsel as tussenvoegsel',
                'medewerker_gebruikers.achternaam as achternaam',
            ])
            ->orderBy('medewerker_gebruikers.achternaam')
            ->orderBy('medewerker_gebruikers.voornaam')
            ->get()
            ->mapWithKeys(fn (object $medewerker): array => [
                $medewerker->id => $this->volledigeNaam(
                    $medewerker->voornaam,
                    $medewerker->tussenvoegsel,
                    $medewerker->achternaam,
                ),
            ]);
    }

    /**
     * @return Collection<int|string, string>
     */
    private function klanten(): Collection
    {
        return DB::connection($this->verbinding)
            ->table('patienten')
            ->join('gebruikers as patient_gebruikers', 'patienten.gebruiker_id', '=', 'patient_gebruikers.id')
            ->select([
                'patienten.id as id',
                'patient_gebruikers.voornaam as voornaam',
                'patient_gebruikers.tussenvoegsel as tussenvoegsel',
                'patient_gebruikers.achternaam as achternaam',
            ])
            ->orderBy('patient_gebruikers.achternaam')
            ->orderBy('patient_gebruikers.voornaam')
            ->get()
            ->mapWithKeys(fn (object $klant): array => [
                $klant->id => $this->volledigeNaam(
                    $klant->voornaam,
                    $klant->tussenvoegsel,
                    $klant->achternaam,
                ),
            ]);
    }

    private function volledigeNaam(?string $voornaam, ?string $tussenvoegsel, ?string $achternaam): string
    {
        return collect([$voornaam, $tussenvoegsel, $achternaam])
            ->filter(fn (?string $deel): bool => filled($deel))
            ->implode(' ');
    }
}
