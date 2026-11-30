<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use PDOException;

class Toevoegen
{
    public const FOUTMELDING = 'De afspraak kon niet worden toegevoegd. Probeer het later opnieuw.';

    public const VERBINDINGSMELDING = 'Geen Verbinding';

    private const TOEVOEGBARE_STATUSSEN = ['aangevraagd', 'bevestigd'];

    private const STANDAARD_BEHANDELING_ID = 1;

    private ?string $verbinding = null;

    public function formulier(): View
    {
        try {
            return view('afspraken.nieuw', [
                'klanten' => $this->klanten(),
                'statussen' => self::statussenVoorToevoegen(),
                'foutmelding' => null,
                'oud' => [],
            ]);
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return view('afspraken.nieuw', self::foutData(null));
        }
    }

    public function beschikbaarheid(Request $request): JsonResponse
    {
        $datumRegels = ['required', 'date_format:Y-m-d'];

        if (! $request->filled('afspraak_id')) {
            $datumRegels[] = 'after_or_equal:today';
        }

        $gegevens = $request->validate([
            'datum' => $datumRegels,
            'afspraak_id' => ['nullable', 'integer', 'exists:afspraken,id'],
        ]);
        $datum = Carbon::parse($gegevens['datum']);

        try {
            $diensten = DB::connection($this->verbinding)
                ->table('beschikbaarheid')
                ->join('medewerkers', 'beschikbaarheid.medewerker_id', '=', 'medewerkers.id')
                ->join('gebruikers as medewerker_gebruikers', 'medewerkers.gebruiker_id', '=', 'medewerker_gebruikers.id')
                ->where('beschikbaarheid.dag_van_week', $datum->dayOfWeekIso)
                ->select([
                    'medewerkers.id as id',
                    'medewerker_gebruikers.voornaam as voornaam',
                    'medewerker_gebruikers.tussenvoegsel as tussenvoegsel',
                    'medewerker_gebruikers.achternaam as achternaam',
                    'beschikbaarheid.begintijd as begintijd',
                    'beschikbaarheid.eindtijd as eindtijd',
                ])
                ->orderBy('medewerker_gebruikers.achternaam')
                ->orderBy('medewerker_gebruikers.voornaam')
                ->orderBy('beschikbaarheid.begintijd')
                ->get();

            $medewerkerIds = $diensten->pluck('id')->unique()->values();
            $afsprakenPerMedewerker = collect();

            if ($medewerkerIds->isNotEmpty()) {
                $afsprakenQuery = DB::connection($this->verbinding)
                    ->table('afspraken')
                    ->whereIn('medewerker_id', $medewerkerIds)
                    ->where('status', '!=', 'geannuleerd')
                    ->where('start_tijd', '<', $datum->copy()->endOfDay())
                    ->where('eind_tijd', '>', $datum->copy()->startOfDay());

                if (isset($gegevens['afspraak_id'])) {
                    $afsprakenQuery->where('id', '!=', $gegevens['afspraak_id']);
                }

                $afsprakenPerMedewerker = $afsprakenQuery
                    ->orderBy('start_tijd')
                    ->get(['medewerker_id', 'start_tijd', 'eind_tijd'])
                    ->groupBy('medewerker_id');
            }

            $medewerkers = $diensten
                ->groupBy('id')
                ->map(function (Collection $dienstenVanMedewerker) use ($afsprakenPerMedewerker): array {
                    $medewerker = $dienstenVanMedewerker->first();
                    $afspraken = $afsprakenPerMedewerker->get($medewerker->id, collect());

                    return [
                        'id' => (int) $medewerker->id,
                        'naam' => $this->volledigeNaam(
                            $medewerker->voornaam,
                            $medewerker->tussenvoegsel,
                            $medewerker->achternaam,
                        ),
                        'diensten' => $dienstenVanMedewerker
                            ->map(fn (object $dienst): array => [
                                'begin' => substr($dienst->begintijd, 0, 5),
                                'eind' => substr($dienst->eindtijd, 0, 5),
                            ])
                            ->values(),
                        'afspraken' => $afspraken
                            ->map(fn (object $afspraak): array => [
                                'medewerker_id' => (int) $afspraak->medewerker_id,
                                'begin' => Carbon::parse($afspraak->start_tijd)->format('H:i'),
                                'eind' => Carbon::parse($afspraak->eind_tijd)->format('H:i'),
                            ])
                            ->values(),
                    ];
                })
                ->values();

            return response()->json(['medewerkers' => $medewerkers]);
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => self::VERBINDINGSMELDING,
            ], 503);
        }
    }

    public function verwerk(Request $request): View|RedirectResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'datum' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'tijdstip' => ['required', 'date_format:H:i'],
                'eind_tijd' => ['required', 'date_format:H:i'],
                'medewerker_id' => ['required', 'integer', 'exists:medewerkers,id'],
                'klant_id' => ['required', 'integer', 'exists:patienten,id'],
                'status' => ['required', 'in:'.implode(',', self::TOEVOEGBARE_STATUSSEN)],
                'opmerking' => ['nullable', 'string', 'max:255'],
            ], [
                'datum.after_or_equal' => 'Kies vandaag of een datum in de toekomst.',
            ]);

            $validator->after(function (ValidationValidator $validator) use ($request): void {
                if ($validator->errors()->hasAny(['datum', 'tijdstip', 'eind_tijd', 'medewerker_id'])) {
                    return;
                }

                $startTijd = Carbon::createFromFormat(
                    '!Y-m-d H:i',
                    $request->input('datum').' '.$request->input('tijdstip'),
                );
                $eindTijd = Carbon::createFromFormat(
                    '!Y-m-d H:i',
                    $request->input('datum').' '.$request->input('eind_tijd'),
                );

                if ($startTijd === false || $eindTijd === false) {
                    $validator->errors()->add('tijdstip', 'Kies een geldige begin- en eindtijd.');

                    return;
                }

                if ($startTijd->isPast()) {
                    $validator->errors()->add('tijdstip', 'Kies een begintijd in de toekomst.');
                }

                if ((int) $startTijd->format('i') % 15 !== 0) {
                    $validator->errors()->add('tijdstip', 'Kies een begintijd per kwartier.');
                }

                if ($startTijd->format('H:i') < '08:00' || $startTijd->format('H:i') > '17:45') {
                    $validator->errors()->add('tijdstip', 'De begintijd moet tussen 08:00 en 17:45 liggen.');
                }

                if ((int) $eindTijd->format('i') % 15 !== 0) {
                    $validator->errors()->add('eind_tijd', 'Kies een eindtijd per kwartier.');
                }

                if ($eindTijd->lessThanOrEqualTo($startTijd)) {
                    $validator->errors()->add('eind_tijd', 'De eindtijd moet na de begintijd liggen.');
                }

                if ($eindTijd->format('H:i') > '18:00') {
                    $validator->errors()->add('eind_tijd', 'De eindtijd moet uiterlijk 18:00 zijn.');
                }

                $beschikbareDiensten = DB::connection($this->verbinding)
                    ->table('beschikbaarheid')
                    ->where('medewerker_id', $request->input('medewerker_id'))
                    ->where('dag_van_week', $startTijd->dayOfWeekIso)
                    ->get(['begintijd', 'eindtijd']);

                $valtBinnenDienst = $beschikbareDiensten->contains(
                    fn (object $dienst): bool => $startTijd->format('H:i:s') >= $dienst->begintijd
                        && $eindTijd->format('H:i:s') <= $dienst->eindtijd,
                );

                if (! $valtBinnenDienst) {
                    $validator->errors()->add(
                        'medewerker_id',
                        'Deze medewerker is op die datum niet beschikbaar op de gekozen tijden.',
                    );

                    return;
                }

                $heeftAfspraak = DB::connection($this->verbinding)
                    ->table('afspraken')
                    ->where('medewerker_id', $request->input('medewerker_id'))
                    ->where('status', '!=', 'geannuleerd')
                    ->where('start_tijd', '<', $eindTijd)
                    ->where('eind_tijd', '>', $startTijd)
                    ->exists();

                if ($heeftAfspraak) {
                    $validator->errors()->add(
                        'tijdstip',
                        'Deze medewerker heeft al een afspraak op het gekozen tijdstip.',
                    );
                }
            });

            $gegevens = $validator->validate();
            $startTijd = Carbon::parse($gegevens['datum'].' '.$gegevens['tijdstip']);
            $eindTijd = Carbon::parse($gegevens['datum'].' '.$gegevens['eind_tijd']);

            Afspraak::on($this->verbinding)->create([
                'patient_id' => $gegevens['klant_id'],
                'medewerker_id' => $gegevens['medewerker_id'],
                'behandeling_id' => self::STANDAARD_BEHANDELING_ID,
                'start_tijd' => $startTijd,
                'eind_tijd' => $eindTijd,
                'status' => $gegevens['status'],
                'opmerking' => $gegevens['opmerking'] ?? null,
            ]);

            return redirect()->route('afspraken.overzicht', [
                'week' => $startTijd->isoWeekYear().'-W'.str_pad((string) $startTijd->isoWeek(), 2, '0', STR_PAD_LEFT),
            ]);
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return view('afspraken.nieuw', array_merge(self::foutData(), [
                'oud' => $request->only(['datum', 'tijdstip', 'eind_tijd', 'medewerker_id', 'klant_id', 'status', 'opmerking']),
            ]));
        }
    }

    /**
     * @return array{medewerkers: Collection<int|string, string>, klanten: Collection<int|string, string>, statussen: array<string, string>, foutmelding: string|null, oud: array<string, mixed>}
     */
    public static function foutData(?string $foutmelding = self::FOUTMELDING): array
    {
        return [
            'medewerkers' => collect(),
            'klanten' => collect(),
            'statussen' => self::statussenVoorToevoegen(),
            'foutmelding' => $foutmelding,
            'oud' => [],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statussenVoorToevoegen(): array
    {
        return array_intersect_key(Afspraak::STATUSSEN, array_flip(self::TOEVOEGBARE_STATUSSEN));
    }

    public function opVerbinding(?string $verbinding): static
    {
        $this->verbinding = $verbinding;

        return $this;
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

    /**
     * @return Collection<int|string, string>
     */
    public function klantenVoorFormulier(): Collection
    {
        return $this->klanten();
    }

    private function volledigeNaam(?string $voornaam, ?string $tussenvoegsel, ?string $achternaam): string
    {
        return collect([$voornaam, $tussenvoegsel, $achternaam])
            ->filter(fn (?string $deel): bool => filled($deel))
            ->implode(' ');
    }
}
