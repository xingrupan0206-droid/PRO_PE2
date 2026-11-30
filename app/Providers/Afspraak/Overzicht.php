<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDOException;

class Overzicht
{
    public const FOUTMELDING = 'Momenteel kunnen er geen afspraken worden gevonden. Probeer het later opnieuw.';

    /** @var array<int, string> */
    private const DAGEN = [
        1 => 'maandag',
        2 => 'dinsdag',
        3 => 'woensdag',
        4 => 'donderdag',
        5 => 'vrijdag',
        6 => 'zaterdag',
        7 => 'zondag',
    ];

    /** @var array<int, string> */
    private const MAANDEN = [
        1 => 'januari',
        2 => 'februari',
        3 => 'maart',
        4 => 'april',
        5 => 'mei',
        6 => 'juni',
        7 => 'juli',
        8 => 'augustus',
        9 => 'september',
        10 => 'oktober',
        11 => 'november',
        12 => 'december',
    ];

    /** @var array<int, string> */
    private const MAANDEN_KORT = [
        1 => 'jan',
        2 => 'feb',
        3 => 'mrt',
        4 => 'apr',
        5 => 'mei',
        6 => 'jun',
        7 => 'jul',
        8 => 'aug',
        9 => 'sep',
        10 => 'okt',
        11 => 'nov',
        12 => 'dec',
    ];

    private const START_WERKTIJD = 8;

    private const EIND_WERKTIJD = 18;

    private ?string $verbinding = null;

    /**
     * @return array{afspraken: Collection<int, array<string, string|null>>, foutmelding: string|null, statusFilter: string|null, medewerkerFilter: string|null, medewerkers: Collection<int|string, string>, statusLabels: array<string, string>, week: array<string, mixed>, afsprakenPerDag: Collection<string, Collection<int, array<string, string|null>>>, uren: Collection<int, string>, afsprakenPerDagUur: Collection<string, Collection<string, Collection<int, array<string, string|null>>>>, heeftBuitenWerktijd: bool, dag: array<string, mixed>, popupAfspraken: Collection<int, array<string, string|null>>}
     */
    public function overzicht(Request $request): array
    {
        $statusFilter = $request->string('status')->toString();
        $medewerkerFilter = trim($request->string('medewerker')->toString());
        $isPatient = false;
        $userId = null;

        if (($user = $request->user()) instanceof User && $user->role?->name === 'patient') {
            $isPatient = true;
            $userId = $user->getKey();
            $medewerkerFilter = '';
        }

        if (! \array_key_exists($statusFilter, Afspraak::STATUSSEN)) {
            $statusFilter = null;
        }

        $gekozenDatum = self::geldigeDatum($request->string('datum')->toString());
        $weekSleutel = $request->string('week')->toString() ?: null;

        if ($gekozenDatum !== null) {
            $weekSleutel = self::weekSleutel($gekozenDatum);
        }

        $week = self::weekGegevens($weekSleutel);

        try {
            $medewerkers = DB::connection($this->verbinding)
                ->table('medewerkers')
                ->join('gebruikers as medewerker_gebruikers', 'medewerkers.gebruiker_id', '=', 'medewerker_gebruikers.id')
                ->select([
                    'medewerkers.id',
                    'medewerker_gebruikers.voornaam',
                    'medewerker_gebruikers.tussenvoegsel',
                    'medewerker_gebruikers.achternaam',
                ])
                ->orderBy('medewerker_gebruikers.achternaam')
                ->orderBy('medewerker_gebruikers.voornaam')
                ->get()
                ->mapWithKeys(fn (object $medewerker): array => [
                    (string) $medewerker->id => $this->volledigeNaam(
                        $medewerker->voornaam,
                        $medewerker->tussenvoegsel,
                        $medewerker->achternaam,
                    ),
                ]);

            $query = Afspraak::on($this->verbinding)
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
                ->whereBetween('afspraken.start_tijd', [$week['maandag'], $week['zondag']])
                ->orderBy('afspraken.start_tijd')
                ->orderBy('afspraken.id');

            if ($isPatient) {
                $query->where('patienten.gebruiker_id', $userId);
            }

            if ($statusFilter !== null) {
                $query->where('afspraken.status', $statusFilter);
            }

            if ($medewerkerFilter !== '') {
                $medewerkerIds = $medewerkers
                    ->filter(fn (string $naam): bool => mb_stripos($naam, $medewerkerFilter) !== false)
                    ->keys();

                $query->whereIn('afspraken.medewerker_id', $medewerkerIds);
            }

            $uren = self::werktijdUren();
            /** @var \Illuminate\Database\Eloquent\Collection<int, Afspraak> $afspraakModellen */
            $afspraakModellen = $query->get();
            $afspraken = $afspraakModellen
                ->map(fn (Afspraak $afspraak): array => $this->mapAfspraak($afspraak));
            $dag = self::dagGegevens($gekozenDatum, $afspraken, $uren);

            return [
                'afspraken' => $afspraken,
                'foutmelding' => null,
                'statusFilter' => $statusFilter,
                'medewerkerFilter' => $medewerkerFilter,
                'medewerkers' => $medewerkers,
                'statusLabels' => Afspraak::STATUSSEN,
                'week' => $week,
                'afsprakenPerDag' => $afspraken->groupBy('dag'),
                'uren' => $uren,
                'afsprakenPerDagUur' => self::groepeerPerDagEnUur($afspraken, $uren),
                'heeftBuitenWerktijd' => $afspraken->contains(
                    fn (array $afspraak): bool => ! $uren->contains($afspraak['uur']),
                ),
                'dag' => $dag,
                'popupAfspraken' => $afspraken
                    ->concat($dag['afspraken'])
                    ->unique('id')
                    ->values(),
            ];
        } catch (PDOException $exception) {
            report($exception);

            return self::foutData();
        }
    }

    public function weergave(Request $request): View
    {
        return view('afspraken.overzicht', $this->overzicht($request));
    }

    /**
     * @return array{afspraken: Collection<int, array<string, string|null>>, foutmelding: string, statusFilter: null, medewerkerFilter: null, medewerkers: Collection<int|string, string>, statusLabels: array<string, string>, week: array<string, mixed>, afsprakenPerDag: Collection<string, Collection<int, array<string, string|null>>>, uren: Collection<int, string>, afsprakenPerDagUur: Collection<string, Collection<string, Collection<int, array<string, string|null>>>>, heeftBuitenWerktijd: bool, dag: array<string, mixed>, popupAfspraken: Collection<int, array<string, string|null>>}
     */
    public static function foutData(): array
    {
        $uren = self::werktijdUren();
        $dag = self::dagGegevens(null, collect(), $uren);

        return [
            'afspraken' => collect(),
            'foutmelding' => self::FOUTMELDING,
            'statusFilter' => null,
            'medewerkerFilter' => null,
            'medewerkers' => collect(),
            'statusLabels' => Afspraak::STATUSSEN,
            'week' => self::weekGegevens(null),
            'afsprakenPerDag' => collect(),
            'uren' => $uren,
            'afsprakenPerDagUur' => collect(),
            'heeftBuitenWerktijd' => false,
            'dag' => $dag,
            'popupAfspraken' => collect(),
        ];
    }

    public function opVerbinding(?string $verbinding): static
    {
        $this->verbinding = $verbinding;

        return $this;
    }

    /**
     * @return array<string, string|null>
     */
    private function mapAfspraak(Afspraak $afspraak): array
    {
        return [
            'id' => (int) $afspraak->id,
            'dag' => $afspraak->start_tijd->toDateString(),
            'uur' => $afspraak->start_tijd->format('H:00'),
            'datum' => $afspraak->start_tijd->format('d-m-Y'),
            'tijdstip' => $afspraak->start_tijd->format('H:i'),
            'eind_tijd' => $afspraak->eind_tijd?->format('H:i'),
            'medewerker' => $this->volledigeNaam(
                $afspraak->medewerker_voornaam,
                $afspraak->medewerker_tussenvoegsel,
                $afspraak->medewerker_achternaam,
            ),
            'klant' => $this->volledigeNaam(
                $afspraak->patient_voornaam,
                $afspraak->patient_tussenvoegsel,
                $afspraak->patient_achternaam,
            ),
            'status' => Afspraak::STATUSSEN[$afspraak->status] ?? (string) $afspraak->status,
            'opmerking' => $afspraak->opmerking === null ? null : (string) $afspraak->opmerking,
        ];
    }

    private function volledigeNaam(?string $voornaam, ?string $tussenvoegsel, ?string $achternaam): string
    {
        return collect([$voornaam, $tussenvoegsel, $achternaam])
            ->filter(fn (?string $deel): bool => filled($deel))
            ->implode(' ');
    }

    /**
     * @return Collection<int, string>
     */
    private static function werktijdUren(): Collection
    {
        return collect(range(self::START_WERKTIJD, self::EIND_WERKTIJD))
            ->map(fn (int $uur): string => \sprintf('%02d:00', $uur));
    }

    /**
     * @param  Collection<int, array<string, string|null>>  $afspraken
     * @param  Collection<int, string>  $uren
     * @return Collection<string, Collection<string, Collection<int, array<string, string|null>>>>
     */
    private static function groepeerPerDagEnUur(Collection $afspraken, Collection $uren): Collection
    {
        return $afspraken->groupBy('dag')->map(
            fn (Collection $perDag): Collection => self::groepeerPerUur($perDag, $uren),
        );
    }

    /**
     * @param  Collection<int, array<string, string|null>>  $afspraken
     * @param  Collection<int, string>  $uren
     * @return Collection<string, Collection<int, array<string, string|null>>>
     */
    private static function groepeerPerUur(Collection $afspraken, Collection $uren): Collection
    {
        return $afspraken->groupBy(
            fn (array $afspraak): string => $uren->contains($afspraak['uur']) ? $afspraak['uur'] : 'buiten',
        );
    }

    private static function geldigeDatum(string $datum): ?Carbon
    {
        if (preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $datum) !== 1) {
            return null;
        }

        try {
            $carbon = Carbon::createFromFormat('!Y-m-d', $datum);
        } catch (\Throwable) {
            return null;
        }

        if ($carbon === false
            || ! $carbon->isValid()
            || $carbon->format('Y-m-d') !== $datum) {
            return null;
        }

        return $carbon->startOfDay();
    }

    /**
     * @param  Collection<int, array<string, string|null>>  $afspraken
     * @param  Collection<int, string>  $uren
     * @return array<string, mixed>
     */
    private static function dagGegevens(?Carbon $datum, Collection $afspraken, Collection $uren): array
    {
        $gekozen = ($datum ?? Carbon::now())->copy()->startOfDay();
        $afsprakenOpDag = $afspraken
            ->filter(fn (array $afspraak): bool => $afspraak['dag'] === $gekozen->toDateString())
            ->values();

        return [
            'datum' => $gekozen->toDateString(),
            'jaar' => (int) $gekozen->year,
            'naam' => self::DAGEN[$gekozen->dayOfWeekIso],
            'label' => $gekozen->format('d-m-Y'),
            'min' => $gekozen->copy()->startOfYear()->toDateString(),
            'max' => $gekozen->copy()->endOfYear()->toDateString(),
            'vorige' => $gekozen->copy()->subDay()->toDateString(),
            'volgende' => $gekozen->copy()->addDay()->toDateString(),
            'dagVanJaar' => (int) $gekozen->dayOfYear,
            'dagenInJaar' => (int) $gekozen->copy()->endOfYear()->dayOfYear,
            'afspraken' => $afsprakenOpDag,
            'afsprakenPerUur' => self::groepeerPerUur($afsprakenOpDag, $uren),
            'heeftBuitenWerktijd' => $afsprakenOpDag->contains(
                fn (array $afspraak): bool => ! $uren->contains($afspraak['uur']),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function weekGegevens(?string $sleutel): array
    {
        $vandaag = Carbon::now();
        $jaar = (int) $vandaag->isoWeekYear();
        $nummer = (int) $vandaag->isoWeek();

        if ($sleutel !== null && preg_match('/^(\d{4})-W(\d{2})$/', $sleutel, $matches) === 1) {
            $voorgesteldJaar = (int) $matches[1];
            $voorgesteldNummer = (int) $matches[2];
            $voorgesteldeMaandag = Carbon::now()->setISODate($voorgesteldJaar, $voorgesteldNummer)->startOfWeek();

            if ($voorgesteldeMaandag->isoWeekYear() === $voorgesteldJaar && $voorgesteldeMaandag->isoWeek() === $voorgesteldNummer) {
                $jaar = $voorgesteldJaar;
                $nummer = $voorgesteldNummer;
            }
        }

        $maandag = Carbon::now()->setISODate($jaar, $nummer)->startOfWeek();
        $zondag = $maandag->copy()->endOfWeek();

        $dagen = collect(range(0, 6))->map(function (int $offset) use ($maandag): array {
            $dag = $maandag->copy()->addDays($offset);
            $maand = (int) $dag->format('n');

            return [
                'datum' => $dag->toDateString(),
                'naam' => self::DAGEN[$dag->dayOfWeekIso],
                'dag' => $dag->format('d'),
                'maand' => self::MAANDEN_KORT[$maand],
                'maandVoluit' => self::MAANDEN[$maand],
            ];
        });

        return [
            'sleutel' => self::weekSleutel($maandag),
            'jaar' => $jaar,
            'nummer' => $nummer,
            'label' => 'Week '.$nummer,
            'periode' => $maandag->format('j').' t/m '.$zondag->format('j').' '.self::MAANDEN[(int) $zondag->format('n')].' '.$zondag->format('Y'),
            'vorige' => self::weekSleutel($maandag->copy()->subWeek()),
            'volgende' => self::weekSleutel($maandag->copy()->addWeek()),
            'huidige' => self::weekSleutel($vandaag),
            'vandaag' => $vandaag->toDateString(),
            'maandag' => $maandag,
            'zondag' => $zondag,
            'dagen' => $dagen,
        ];
    }

    private static function weekSleutel(Carbon $datum): string
    {
        return $datum->isoWeekYear().'-W'.str_pad((string) $datum->isoWeek(), 2, '0', STR_PAD_LEFT);
    }
}
