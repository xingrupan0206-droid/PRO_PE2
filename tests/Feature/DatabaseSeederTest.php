<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\Dashboard\Afspraak;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_accounts_can_authenticate_and_have_their_roles(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00'));
        $this->seed();
        $this->maakDashboardAfspraken();

        $user = User::where('email', 'admin@tandarts.nl')->firstOrFail();

        $this->assertSame('admin', $user->role->name);
        $this->assertSame('Sanne de Vries', $user->name);
        $this->get(route('login'))->assertOk();

        $this->post(route('login.store'), [
            'email' => 'admin@tandarts.nl',
            'password' => 'wachtwoord',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('appointmentsToday', fn (Collection $appointments): bool => $appointments->count() === 3)
            ->assertSee('Sanne de Vries')
            ->assertSee('13:30')
            ->assertSee('14:00')
            ->assertSee('15:00')
            ->assertSee('Afspraak toevoegen')
            ->assertSee(route('afspraken.create'), false)
            ->assertSee('Alle afspraken')
            ->assertSee(route('afspraken.overzicht'), false);
    }

    public function test_patient_sees_only_their_next_appointment_and_no_add_button_on_the_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00'));
        $this->seed();
        $this->maakDashboardAfspraken();
        $patient = User::findOrFail(6);

        $this->actingAs($patient)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('appointmentsToday', fn (Collection $appointments): bool => $appointments->count() === 1
                && $appointments->first()['id'] === 1)
            ->assertSee('Jouw aankomende afspraak')
            ->assertSee('data-dashboard-afspraak="dashboard-afspraak-1"', false)
            ->assertSee('<dialog class="afspraak-popup" id="dashboard-afspraak-1"', false)
            ->assertSee('13:30')
            ->assertSee('Medewerker: Pieter Jansen')
            ->assertSee('Controle van eigen gebit.')
            ->assertSee('Alle afspraken')
            ->assertDontSee('15:00')
            ->assertDontSee('Emma Mulder')
            ->assertDontSee('Afspraak toevoegen');
    }

    public function test_employee_sees_only_their_own_upcoming_appointments_on_the_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00'));
        $this->seed();
        $this->maakDashboardAfspraken();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('appointmentsToday', fn (Collection $appointments): bool => $appointments->count() === 2
                && $appointments->pluck('id')->all() === [1, 3])
            ->assertSee('Jan Smit')
            ->assertSee('Emma Mulder')
            ->assertSee('13:30')
            ->assertSee('14:00')
            ->assertDontSee('15:00')
            ->assertSee('Alle afspraken')
            ->assertSee('Afspraak toevoegen')
            ->assertSee(route('afspraken.create'), false);
    }

    public function test_database_failure_shows_message_instead_of_dashboard_appointments(): void
    {
        $this->seed();
        $admin = User::findOrFail(1);
        Schema::dropIfExists('afspraken');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(Afspraak::FOUTMELDING)
            ->assertDontSee('data-dashboard-afspraak=', false);
    }

    public function test_database_connection_failure_while_loading_session_renders_dashboard_fallback(): void
    {
        $this->seed();
        $admin = User::findOrFail(1);
        $defaultConnection = config('database.default');
        $sessionDriver = config('session.driver');

        config([
            'database.default' => 'unavailable',
            'database.connections.unavailable' => [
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
            ],
            'session.driver' => 'database',
        ]);
        DB::purge('unavailable');

        try {
            $this->actingAs($admin)
                ->withCookie(config('session.cookie'), 'unavailable-session')
                ->get(route('dashboard'))
                ->assertServiceUnavailable()
                ->assertViewIs('dashboard-fout')
                ->assertSee(Afspraak::FOUTMELDING)
                ->assertSee('Alle afspraken')
                ->assertSee(route('afspraken.overzicht'), false)
                ->assertSee(route('dashboard'), false);
        } finally {
            config([
                'database.default' => $defaultConnection,
                'session.driver' => $sessionDriver,
            ]);
            DB::purge('unavailable');
        }
    }

    public function test_seeders_load_the_sql_sample_data_and_dashboard_views(): void
    {
        $this->seed();

        $this->assertSame(5, DB::table('roles')->count());
        $this->assertSame(10, DB::table('users')->count());
        $this->assertSame(5, DB::table('patients')->count());
        $this->assertSame(7, DB::table('appointments')->count());
        $this->assertSame(3, DB::table('invoices')->count());
        $this->assertSame(13, DB::table('availabilities')->count());
        $this->assertSame(7, DB::table('v_dashboard_populaire_behandelingen')->count());
    }

    private function maakDashboardAfspraken(): void
    {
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
            $table->dateTime('start_tijd');
            $table->dateTime('eind_tijd');
            $table->string('status');
            $table->string('opmerking')->nullable();
        });

        DB::table('gebruikers')->insert([
            ['id' => 2, 'voornaam' => 'Pieter', 'tussenvoegsel' => null, 'achternaam' => 'Jansen'],
            ['id' => 3, 'voornaam' => 'Fatima', 'tussenvoegsel' => 'el', 'achternaam' => 'Amrani'],
            ['id' => 6, 'voornaam' => 'Jan', 'tussenvoegsel' => null, 'achternaam' => 'Smit'],
            ['id' => 7, 'voornaam' => 'Emma', 'tussenvoegsel' => null, 'achternaam' => 'Mulder'],
        ]);

        DB::table('medewerkers')->insert([
            ['id' => 1, 'gebruiker_id' => 2],
            ['id' => 2, 'gebruiker_id' => 3],
        ]);

        DB::table('patienten')->insert([
            ['id' => 1, 'gebruiker_id' => 6],
            ['id' => 2, 'gebruiker_id' => 7],
        ]);

        DB::table('afspraken')->insert([
            ['id' => 1, 'patient_id' => 1, 'medewerker_id' => 1, 'start_tijd' => '2026-11-30 13:30:00', 'eind_tijd' => '2026-11-30 14:00:00', 'status' => 'bevestigd', 'opmerking' => 'Controle van eigen gebit.'],
            ['id' => 2, 'patient_id' => 1, 'medewerker_id' => 2, 'start_tijd' => '2026-11-30 15:00:00', 'eind_tijd' => '2026-11-30 15:30:00', 'status' => 'aangevraagd', 'opmerking' => null],
            ['id' => 3, 'patient_id' => 2, 'medewerker_id' => 1, 'start_tijd' => '2026-11-30 14:00:00', 'eind_tijd' => '2026-11-30 14:30:00', 'status' => 'bevestigd', 'opmerking' => null],
            ['id' => 4, 'patient_id' => 1, 'medewerker_id' => 1, 'start_tijd' => '2026-11-30 11:00:00', 'eind_tijd' => '2026-11-30 11:30:00', 'status' => 'afgerond', 'opmerking' => null],
            ['id' => 5, 'patient_id' => 1, 'medewerker_id' => 2, 'start_tijd' => '2026-12-01 09:00:00', 'eind_tijd' => '2026-12-01 09:30:00', 'status' => 'bevestigd', 'opmerking' => null],
            ['id' => 6, 'patient_id' => 1, 'medewerker_id' => 1, 'start_tijd' => '2026-11-30 16:00:00', 'eind_tijd' => '2026-11-30 16:30:00', 'status' => 'geannuleerd', 'opmerking' => null],
        ]);
    }
}
