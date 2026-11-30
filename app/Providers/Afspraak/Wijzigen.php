<?php

namespace App\Providers\Afspraak;

use App\Models\Afspraak;
use Illuminate\Contracts\View\View;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use PDOException;

class Wijzigen
{
    public const FOUTMELDING = 'De afspraak kon niet worden gewijzigd. Probeer het later opnieuw.';

    public function formulier(Afspraak $afspraak, Toevoegen $toevoegen): View
    {
        try {
            return view('afspraken.nieuw', [
                'klanten' => $toevoegen->klantenVoorFormulier(),
                'statussen' => Afspraak::STATUSSEN,
                'foutmelding' => null,
                'oud' => self::formulierWaardenVoor($afspraak),
                'isWijzigen' => true,
                'afspraakId' => $afspraak->getKey(),
            ]);
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return view('afspraken.nieuw', self::foutData($afspraak));
        }
    }

    public function verwerk(Request $request, string $afspraakId): View|RedirectResponse
    {
        $afspraak = null;

        try {
            $afspraak = Afspraak::find($afspraakId);

            if ($afspraak === null) {
                return redirect()
                    ->route('afspraken.overzicht')
                    ->with('melding', 'Afspraak niet gevonden');
            }

            $datumRegels = ['required', 'date_format:Y-m-d'];

            if ($afspraak->start_tijd->isFuture()) {
                $datumRegels[] = 'after_or_equal:today';
            }

            $validator = Validator::make($request->all(), [
                'datum' => $datumRegels,
                'tijdstip' => ['required', 'date_format:H:i'],
                'eind_tijd' => ['required', 'date_format:H:i'],
                'medewerker_id' => ['required', 'integer', 'exists:medewerkers,id'],
                'opmerking' => ['nullable', 'string', 'max:255'],
            ], [
                'datum.after_or_equal' => 'Kies vandaag of een datum in de toekomst.',
            ]);

            $validator->after(function (ValidationValidator $validator) use ($request, $afspraak): void {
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

                if ($afspraak->start_tijd->isFuture() && $startTijd->isPast()) {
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

                $beschikbareDiensten = DB::connection($afspraak->getConnectionName())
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

                $heeftAfspraak = DB::connection($afspraak->getConnectionName())
                    ->table('afspraken')
                    ->where('id', '!=', $afspraak->getKey())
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

            $velden = [
                'medewerker_id' => $gegevens['medewerker_id'],
                'start_tijd' => $startTijd,
                'eind_tijd' => $eindTijd,
                'opmerking' => $gegevens['opmerking'] ?? null,
            ];

            $planningIsGewijzigd = ! $afspraak->start_tijd->equalTo($startTijd)
                || $afspraak->eind_tijd === null
                || ! $afspraak->eind_tijd->equalTo($eindTijd);

            if ($afspraak->status !== 'geannuleerd' && $eindTijd->isPast()) {
                $velden['status'] = 'afgerond';
            } elseif ($afspraak->status !== 'geannuleerd' && $planningIsGewijzigd) {
                $velden['status'] = 'verzet';
            }

            $aantalBijgewerkt = DB::connection($afspraak->getConnectionName())
                ->table('afspraken')
                ->where('id', $afspraakId)
                ->update($velden);

            if ($aantalBijgewerkt === 0 && ! Afspraak::whereKey($afspraakId)->exists()) {
                return redirect()
                    ->route('afspraken.overzicht')
                    ->with('melding', 'Afspraak niet gevonden');
            }

            return redirect()
                ->route('afspraken.overzicht', [
                    'week' => $startTijd->isoWeekYear().'-W'.str_pad((string) $startTijd->isoWeek(), 2, '0', STR_PAD_LEFT),
                ])
                ->with('melding', 'Afspraak Gewijzigd');
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            $oudeWaarden = $afspraak ? self::formulierWaardenVoor($afspraak) : [];

            return view('afspraken.nieuw', array_merge(self::foutData($afspraak ?? $afspraakId), [
                'foutmelding' => self::FOUTMELDING,
                'oud' => array_merge(
                    $oudeWaarden,
                    $request->only(['datum', 'tijdstip', 'eind_tijd', 'medewerker_id', 'opmerking']),
                ),
            ]));
        }
    }

    /**
     * @return array{medewerkers: \Illuminate\Support\Collection<int|string, string>, klanten: \Illuminate\Support\Collection<int|string, string>, statussen: array<string, string>, foutmelding: string|null, oud: array<string, mixed>, isWijzigen: bool, afspraakId: int|string|null}
     */
    public static function foutData(Afspraak|int|string|null $afspraak = null): array
    {
        $afspraakModel = $afspraak instanceof Afspraak ? $afspraak : null;

        return [
            'medewerkers' => collect(),
            'klanten' => collect(),
            'statussen' => Afspraak::STATUSSEN,
            'foutmelding' => self::FOUTMELDING,
            'oud' => $afspraakModel ? self::formulierWaardenVoor($afspraakModel) : [],
            'isWijzigen' => true,
            'afspraakId' => $afspraakModel?->getKey() ?? $afspraak,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function formulierWaardenVoor(Afspraak $afspraak): array
    {
        return [
            'datum' => $afspraak->start_tijd->toDateString(),
            'tijdstip' => $afspraak->start_tijd->format('H:i'),
            'eind_tijd' => $afspraak->eind_tijd?->format('H:i') ?? '',
            'medewerker_id' => (string) $afspraak->medewerker_id,
            'klant_id' => (string) $afspraak->patient_id,
            'status' => $afspraak->status,
            'opmerking' => $afspraak->opmerking,
        ];
    }
}
