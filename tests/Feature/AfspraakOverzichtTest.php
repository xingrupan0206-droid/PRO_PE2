<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\Afspraak\Overzicht;
use App\Providers\Afspraak\Toevoegen;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AfspraakOverzichtTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employee_sees_a_week_agenda_with_clickable_appointment_details(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $response = $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['week' => '2026-W46']));

        $response->assertOk()
            ->assertViewIs('afspraken.overzicht')
            ->assertViewHas('afspraken', fn (Collection $afspraken): bool => $afspraken->count() === 3)
            ->assertViewHas('week', fn (array $week): bool => $week['sleutel'] === '2026-W46'
                && $week['dagen']->count() === 7)
            ->assertViewHas('uren', fn (Collection $uren): bool => $uren->count() === 11
                && $uren->first() === '08:00'
                && $uren->last() === '18:00')
            ->assertSee('Week 46')
            ->assertSee('maandag')
            ->assertSee('dinsdag')
            ->assertSee('woensdag')
            ->assertSee('donderdag')
            ->assertSee('vrijdag')
            ->assertSee('zaterdag')
            ->assertSee('zondag')
            ->assertSee('08:00')
            ->assertSee('18:00')
            ->assertSeeInOrder(['Tijd</span>', 'Bekijk afspraak van Jan Smit van 09:00 tot 09:30'], false)
            ->assertSee('data-afspraak="afspraak-1"', false)
            ->assertSee('<dialog class="popup" id="afspraak-1">', false)
            ->assertSee('10-11-2026')
            ->assertSee('09:00')
            ->assertSee('Pieter Jansen')
            ->assertSee('Fatima el Amrani')
            ->assertSee('Jan Smit')
            ->assertSee('Medewerker')
            ->assertSee('afgerond');
    }

    public function test_week_navigation_keeps_the_selected_status(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['week' => '2026-W48', 'status' => 'bevestigd']))
            ->assertOk()
            ->assertSee(e(route('afspraken.overzicht', ['week' => '2026-W47', 'status' => 'bevestigd'])), false)
            ->assertSee(e(route('afspraken.overzicht', ['week' => '2026-W49', 'status' => 'bevestigd'])), false);
    }

    public function test_selected_day_shows_week_appointments_and_date_picker(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $response = $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['datum' => '2026-12-02']));

        $response->assertOk()
            ->assertViewHas('week', fn (array $week): bool => $week['sleutel'] === '2026-W49')
            ->assertViewHas('dag', function (array $dag): bool {
                return $dag['datum'] === '2026-12-02'
                    && $dag['jaar'] === 2026
                    && $dag['dagVanJaar'] === 336
                    && $dag['dagenInJaar'] === 365
                    && $dag['vorige'] === '2026-12-01'
                    && $dag['volgende'] === '2026-12-03'
                    && $dag['afspraken']->count() === 1
                    && $dag['afspraken']->first()['eind_tijd'] === '10:30';
            })
            ->assertSee('type="date" name="datum" value="2026-12-02"', false)
            ->assertSee('id="desktop-datum-kiezer"', false)
            ->assertSee('id="dag-datum-kiezer"', false)
            ->assertSee('Vorige dag')
            ->assertSee('Volgende dag')
            ->assertSee('Woensdag 02 december');
    }

    public function test_date_picker_accepts_a_date_in_another_year(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['datum' => '2027-01-03']))
            ->assertOk()
            ->assertViewHas('week', fn (array $week): bool => $week['sleutel'] === '2026-W53')
            ->assertViewHas('dag', fn (array $dag): bool => $dag['datum'] === '2027-01-03'
                && $dag['jaar'] === 2027
                && $dag['vorige'] === '2027-01-02'
                && $dag['volgende'] === '2027-01-04')
            ->assertSee('type="date" name="datum" value="2027-01-03"', false);
    }

    public function test_invalid_date_falls_back_to_today(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $response = $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['datum' => '2026-02-30']));

        $response->assertOk()
            ->assertViewHas('week', fn (array $week): bool => $week['sleutel'] === '2026-W48')
            ->assertViewHas('dag', fn (array $dag): bool => $dag['datum'] === '2026-11-27'
                && $dag['afspraken']->isEmpty())
            ->assertSee('name="datum" value="2026-11-27"', false);
    }

    public function test_database_failure_shows_error_message_without_overview(): void
    {
        $this->seed();
        $employee = User::findOrFail(2);

        config(['database.connections.unavailable' => $this->onbeschikbareVerbinding()]);
        $this->app->instance(Overzicht::class, (new Overzicht)->opVerbinding('unavailable'));

        $this->actingAs($employee)
            ->get(route('afspraken.overzicht'))
            ->assertOk()
            ->assertSee(Overzicht::FOUTMELDING)
            ->assertDontSee('Tijdstip');
    }

    public function test_status_filter_only_shows_appointments_with_the_selected_status(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $response = $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49', 'status' => 'geannuleerd']));

        $response->assertOk()
            ->assertViewHas('statusFilter', 'geannuleerd')
            ->assertViewHas('afspraken', fn (Collection $afspraken): bool => $afspraken->count() === 1
                && $afspraken->first()['status'] === 'geannuleerd')
            ->assertSee('name="week" value="2026-W49"', false)
            ->assertSee('30-11-2026');
    }

    public function test_unknown_status_filter_shows_all_appointments(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.overzicht', ['week' => '2026-W46', 'status' => 'onbekend']))
            ->assertOk()
            ->assertViewHas('statusFilter', null)
            ->assertViewHas('afspraken', fn (Collection $afspraken): bool => $afspraken->count() === 3);
    }

    public function test_admin_can_open_the_add_appointment_form(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.create'))
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee('Nieuwe afspraak toevoegen')
            ->assertSee('Pieter Jansen')
            ->assertSee('Jan Smit')
            ->assertSee('bevestigd');
    }

    public function test_admin_can_add_an_appointment_and_it_appears_in_the_overview(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-05',
                'tijdstip' => '14:15',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']));

        $this->assertDatabaseCount('afspraken', 8)
            ->assertDatabaseHas('afspraken', [
                'patient_id' => 3,
                'medewerker_id' => 1,
                'start_tijd' => '2026-12-05 14:15:00',
                'status' => 'bevestigd',
            ]);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertOk()
            ->assertSee('05-12-2026')
            ->assertSee('14:15')
            ->assertSee('Ahmed Yilmaz');
    }

    public function test_appointment_is_not_saved_when_database_is_unavailable(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        config(['database.connections.unavailable' => $this->onbeschikbareVerbinding()]);
        $this->app->instance(Toevoegen::class, (new Toevoegen)->opVerbinding('unavailable'));

        $this->actingAs($admin)
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-05',
                'tijdstip' => '14:15',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee(Toevoegen::FOUTMELDING);

        $this->assertDatabaseCount('afspraken', 7)
            ->assertDatabaseMissing('afspraken', [
                'start_tijd' => '2026-12-05 14:15:00',
            ]);
    }

    public function test_database_failure_during_add_form_shows_message_instead_of_error_page(): void
    {
        $this->seed();
        $user = User::findOrFail(1);
        $sessieSleutel = Auth::guard()->getName();
        $standaardVerbinding = config('database.default');

        config([
            'database.default' => 'unavailable',
            'database.connections.unavailable' => $this->onbeschikbareVerbinding(),
        ]);
        DB::purge('unavailable');

        try {
            $this->withSession([$sessieSleutel => $user->getAuthIdentifier()])
                ->get(route('afspraken.create'))
                ->assertOk()
                ->assertSee(Toevoegen::FOUTMELDING);
        } finally {
            config(['database.default' => $standaardVerbinding]);
        }
    }

    public function test_employee_cannot_open_the_add_appointment_form(): void
    {
        $this->seed();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.create'))
            ->assertForbidden();
    }

    public function test_employee_cannot_add_an_appointment(): void
    {
        $this->seed();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->post(route('afspraken.store'), ['datum' => '2026-12-05'])
            ->assertForbidden();
    }

    public function test_database_failure_during_authentication_shows_message_instead_of_error_page(): void
    {
        $this->seed();
        $user = User::findOrFail(2);
        $sessieSleutel = Auth::guard()->getName();
        $standaardVerbinding = config('database.default');

        config([
            'database.default' => 'unavailable',
            'database.connections.unavailable' => $this->onbeschikbareVerbinding(),
        ]);
        DB::purge('unavailable');

        try {
            $this->withSession([$sessieSleutel => $user->getAuthIdentifier()])
                ->get(route('afspraken.overzicht'))
                ->assertOk()
                ->assertSee(Overzicht::FOUTMELDING)
                ->assertDontSee('Tijdstip');
        } finally {
            config(['database.default' => $standaardVerbinding]);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('afspraken.overzicht'))
            ->assertRedirect(route('login'));
    }

    public function test_patient_cannot_open_the_overview(): void
    {
        $this->seed();
        $patient = User::findOrFail(6);

        $this->actingAs($patient)
            ->get(route('afspraken.overzicht'))
            ->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function onbeschikbareVerbinding(): array
    {
        return [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'Tandarts',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ];
    }

    private function maakNederlandseAfspraakData(): void
    {
        Schema::dropIfExists('afspraken');
        Schema::dropIfExists('medewerkers');
        Schema::dropIfExists('patienten');
        Schema::dropIfExists('gebruikers');

        Schema::create('gebruikers', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('voornaam');
            $table->string('tussenvoegsel')->nullable();
            $table->string('achternaam');
        });

        Schema::create('medewerkers', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('gebruiker_id');
        });

        Schema::create('patienten', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('gebruiker_id');
        });

        Schema::create('afspraken', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('patient_id');
            $table->unsignedInteger('medewerker_id');
            $table->unsignedInteger('behandeling_id')->nullable();
            $table->dateTime('start_tijd');
            $table->dateTime('eind_tijd')->nullable();
            $table->string('status');
            $table->string('opmerking')->nullable();
        });

        DB::table('gebruikers')->insert([
            ['id' => 1, 'voornaam' => 'Sanne', 'tussenvoegsel' => 'de', 'achternaam' => 'Vries'],
            ['id' => 2, 'voornaam' => 'Pieter', 'tussenvoegsel' => null, 'achternaam' => 'Jansen'],
            ['id' => 3, 'voornaam' => 'Fatima', 'tussenvoegsel' => 'el', 'achternaam' => 'Amrani'],
            ['id' => 4, 'voornaam' => 'Lotte', 'tussenvoegsel' => null, 'achternaam' => 'Bakker'],
            ['id' => 5, 'voornaam' => 'Mark', 'tussenvoegsel' => null, 'achternaam' => 'Visser'],
            ['id' => 6, 'voornaam' => 'Jan', 'tussenvoegsel' => null, 'achternaam' => 'Smit'],
            ['id' => 7, 'voornaam' => 'Emma', 'tussenvoegsel' => null, 'achternaam' => 'Mulder'],
            ['id' => 8, 'voornaam' => 'Ahmed', 'tussenvoegsel' => null, 'achternaam' => 'Yilmaz'],
            ['id' => 9, 'voornaam' => 'Sophie', 'tussenvoegsel' => 'van', 'achternaam' => 'Dijk'],
            ['id' => 10, 'voornaam' => 'Daan', 'tussenvoegsel' => null, 'achternaam' => 'Meijer'],
        ]);

        DB::table('medewerkers')->insert([
            ['id' => 1, 'gebruiker_id' => 2],
            ['id' => 2, 'gebruiker_id' => 3],
            ['id' => 3, 'gebruiker_id' => 4],
            ['id' => 4, 'gebruiker_id' => 5],
        ]);

        DB::table('patienten')->insert([
            ['id' => 1, 'gebruiker_id' => 6],
            ['id' => 2, 'gebruiker_id' => 7],
            ['id' => 3, 'gebruiker_id' => 8],
            ['id' => 4, 'gebruiker_id' => 9],
            ['id' => 5, 'gebruiker_id' => 10],
        ]);

        DB::table('afspraken')->insert([
            ['id' => 1, 'patient_id' => 1, 'medewerker_id' => 1, 'start_tijd' => '2026-11-10 09:00:00', 'eind_tijd' => '2026-11-10 09:30:00', 'status' => 'afgerond'],
            ['id' => 2, 'patient_id' => 2, 'medewerker_id' => 3, 'start_tijd' => '2026-11-11 10:00:00', 'eind_tijd' => '2026-11-11 10:30:00', 'status' => 'afgerond'],
            ['id' => 3, 'patient_id' => 3, 'medewerker_id' => 2, 'start_tijd' => '2026-11-12 14:00:00', 'eind_tijd' => '2026-11-12 14:30:00', 'status' => 'afgerond'],
            ['id' => 4, 'patient_id' => 4, 'medewerker_id' => 1, 'start_tijd' => '2026-11-24 09:30:00', 'eind_tijd' => '2026-11-24 10:00:00', 'status' => 'bevestigd'],
            ['id' => 5, 'patient_id' => 5, 'medewerker_id' => 3, 'start_tijd' => '2026-11-25 11:00:00', 'eind_tijd' => '2026-11-25 11:30:00', 'status' => 'aangevraagd'],
            ['id' => 6, 'patient_id' => 1, 'medewerker_id' => 2, 'start_tijd' => '2026-11-30 13:30:00', 'eind_tijd' => '2026-11-30 14:00:00', 'status' => 'geannuleerd'],
            ['id' => 7, 'patient_id' => 2, 'medewerker_id' => 1, 'start_tijd' => '2026-12-02 10:00:00', 'eind_tijd' => '2026-12-02 10:30:00', 'status' => 'bevestigd'],
        ]);
    }
}
