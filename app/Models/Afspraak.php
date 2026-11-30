<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
