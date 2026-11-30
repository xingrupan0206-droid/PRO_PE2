<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read int $id
 * @property-read int $patient_id
 * @property-read int $medewerker_id
 * @property-read Carbon $start_tijd
 * @property-read Carbon|null $eind_tijd
 * @property-read string $status
 * @property-read string|null $opmerking
 * @property-read string|null $medewerker_voornaam
 * @property-read string|null $medewerker_tussenvoegsel
 * @property-read string|null $medewerker_achternaam
 * @property-read string|null $patient_voornaam
 * @property-read string|null $patient_tussenvoegsel
 * @property-read string|null $patient_achternaam
 */
class Afspraak extends Model
{
    /** @var array<string, string> */
    public const STATUSSEN = [
        'aangevraagd' => 'aangevraagd',
        'bevestigd' => 'bevestigd',
        'verzet' => 'verzet',
        'geannuleerd' => 'geannuleerd',
        'afgerond' => 'afgerond',
    ];

    protected $table = 'afspraken';

    public $timestamps = false;

    /** @var array<int, string> */
    protected $fillable = [
        'patient_id',
        'medewerker_id',
        'behandeling_id',
        'start_tijd',
        'eind_tijd',
        'status',
        'opmerking',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_tijd' => 'datetime',
            'eind_tijd' => 'datetime',
        ];
    }
}
