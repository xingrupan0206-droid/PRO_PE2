<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\Afspraak\Overzicht;
use App\Providers\Afspraak\Toevoegen;
use Illuminate\Auth\SessionGuard;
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
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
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
            ->assertSee('Verwijderen')
            ->assertSee('Wijzigen')
            ->assertSee('Annuleren')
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

    public function test_admin_can_delete_appointment_after_confirmation(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht', ['week' => '2026-W46']))
            ->assertOk()
            ->assertSee('data-bevestig-verwijderen="bevestig-verwijderen-1"', false)
            ->assertSee('Weet je zeker dat je deze afspraak wilt verwijderen?')
            ->assertSee('Annuleren');

        $this->actingAs($admin)
            ->delete(route('afspraken.destroy', 1), [
                'week' => '2026-W46',
                'medewerker' => 'Pieter',
            ])
            ->assertRedirect(route('afspraken.overzicht', [
                'week' => '2026-W46',
                'medewerker' => 'Pieter',
            ]))
            ->assertSessionHas('melding', 'Afspraak Verwijderd');

        $this->assertDatabaseMissing('afspraken', ['id' => 1]);
    }

    public function test_employee_can_delete_an_appointment(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->delete(route('afspraken.destroy', 1))
            ->assertRedirect(route('afspraken.overzicht'))
            ->assertSessionHas('melding', 'Afspraak Verwijderd');

        $this->assertDatabaseMissing('afspraken', ['id' => 1]);
    }

    public function test_deleting_an_appointment_that_is_already_gone_shows_not_found_message(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);
        DB::table('afspraken')->where('id', 1)->delete();

        $this->actingAs($admin)
            ->delete(route('afspraken.destroy', 1), ['week' => '2026-W46'])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W46']))
            ->assertSessionHas('melding', 'Geen afspraak gevonden');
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

    public function test_employee_filter_accepts_a_typed_name_and_only_shows_matching_appointments(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.overzicht', [
                'week' => '2026-W46',
                'medewerker' => 'Pieter',
            ]))
            ->assertOk()
            ->assertViewHas('medewerkerFilter', 'Pieter')
            ->assertViewHas('afspraken', fn (Collection $afspraken): bool => $afspraken->count() === 1
                && $afspraken->first()['medewerker'] === 'Pieter Jansen')
            ->assertSee('id="medewerker-week"', false)
            ->assertSee('id="medewerker-dag"', false)
            ->assertSee('value="Pieter"', false)
            ->assertSee(e(route('afspraken.overzicht', [
                'week' => '2026-W47',
                'medewerker' => 'Pieter',
            ])), false);
    }

    public function test_admin_can_open_the_add_appointment_form(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.create'))
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee('Nieuwe afspraak toevoegen')
            ->assertSee('type="date" name="datum" min="2026-11-27"', false)
            ->assertSee('data-vandaag="2026-11-27" data-minimale-tijd="12:15"', false)
            ->assertSee('id="tijdstip" type="text" name="tijdstip"', false)
            ->assertSee('id="eind_tijd" type="text" name="eind_tijd"', false)
            ->assertSee('aria-haspopup="listbox"', false)
            ->assertSee('role="listbox"', false)
            ->assertDontSee('type="time"', false)
            ->assertSee('Kies eerst een datum')
            ->assertSee('Jan Smit')
            ->assertSee('textarea id="opmerking" name="opmerking" maxlength="255"', false)
            ->assertSee('Patiënt')
            ->assertSee('Kies een patiënt')
            ->assertSee('value="aangevraagd"', false)
            ->assertSee('value="bevestigd"', false)
            ->assertDontSee('value="verzet"', false)
            ->assertDontSee('value="geannuleerd"', false)
            ->assertSee('bevestigd');
    }

    public function test_admin_can_open_the_edit_form_without_an_editable_status_field(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.edit', 7))
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee('<h1>Afspraak wijzigen</h1>', false)
            ->assertSee('data-afspraak-id="7"', false)
            ->assertSee('id="status" class="status-lezen" type="text" value="bevestigd" readonly', false)
            ->assertDontSee('name="status"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('id="klant_id" class="status-lezen" type="text" value="Emma Mulder" readonly', false)
            ->assertDontSee('name="klant_id"', false)
            ->assertSee('name="opmerking"', false);
    }

    public function test_admin_sees_the_edit_link_in_the_appointment_popup(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertOk()
            ->assertSee(route('afspraken.edit', 7), false)
            ->assertSee(route('afspraken.cancel', 7), false)
            ->assertSee('id="bevestig-annuleren-7"', false)
            ->assertSee('>Ja</button>', false)
            ->assertSeeInOrder([
                '>Verwijderen</button>',
                '>Wijzigen</a>',
                '>Annuleren</button>',
                '>Sluiten</button>',
            ], false);
    }

    public function test_admin_can_confirm_appointment_cancellation_and_status_becomes_cancelled(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->patch(route('afspraken.cancel', 7), ['week' => '2026-W49'])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak Geannuleerd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'status' => 'geannuleerd',
        ]);
    }

    public function test_canceling_an_appointment_deleted_by_another_user_shows_not_found(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);
        DB::table('afspraken')->where('id', 7)->delete();

        $this->actingAs($admin)
            ->patch(route('afspraken.cancel', 7), ['week' => '2026-W49'])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak niet gevonden');

        $this->assertDatabaseMissing('afspraken', ['id' => 7]);
        $this->assertDatabaseCount('afspraken', 6);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertOk()
            ->assertSee('<p class="fout" role="alert">Afspraak niet gevonden</p>', false);
    }

    public function test_admin_can_update_appointment_fields_without_changing_patient_or_status(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-02',
                'tijdstip' => '10:00',
                'eind_tijd' => '10:30',
                'medewerker_id' => 2,
                'klant_id' => 3,
                'opmerking' => 'Aangepaste afspraak',
                'status' => 'geannuleerd',
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak Gewijzigd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'patient_id' => 2,
            'medewerker_id' => 2,
            'start_tijd' => '2026-12-02 10:00:00',
            'eind_tijd' => '2026-12-02 10:30:00',
            'status' => 'bevestigd',
            'opmerking' => 'Aangepaste afspraak',
        ]);
    }

    public function test_changing_an_appointment_date_sets_its_status_to_rescheduled(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-03',
                'tijdstip' => '10:00',
                'eind_tijd' => '10:30',
                'medewerker_id' => 1,
                'klant_id' => 2,
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak Gewijzigd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'start_tijd' => '2026-12-03 10:00:00',
            'eind_tijd' => '2026-12-03 10:30:00',
            'status' => 'verzet',
        ]);
    }

    public function test_changing_an_appointment_time_sets_its_status_to_rescheduled(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-02',
                'tijdstip' => '10:15',
                'eind_tijd' => '10:45',
                'medewerker_id' => 1,
                'klant_id' => 2,
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak Gewijzigd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'start_tijd' => '2026-12-02 10:15:00',
            'eind_tijd' => '2026-12-02 10:45:00',
            'status' => 'verzet',
        ]);
    }

    public function test_scheduler_completes_past_appointments_but_leaves_cancelled_and_future_appointments_unchanged(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 17:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();

        $this->artisan('afspraken:markeer-afgerond')->assertExitCode(0);

        $this->assertDatabaseHas('afspraken', ['id' => 4, 'status' => 'afgerond']);
        $this->assertDatabaseHas('afspraken', ['id' => 5, 'status' => 'afgerond']);
        $this->assertDatabaseHas('afspraken', ['id' => 6, 'status' => 'geannuleerd']);
        $this->assertDatabaseHas('afspraken', ['id' => 7, 'status' => 'bevestigd']);
    }

    public function test_edit_availability_does_not_count_the_appointment_being_edited_as_a_conflict(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->getJson(route('afspraken.beschikbaarheid', [
                'datum' => '2026-12-02',
                'afspraak_id' => 7,
            ]))
            ->assertOk()
            ->assertJsonPath('medewerkers.2.afspraken', []);
    }

    public function test_update_rejects_an_overlap_with_another_appointment(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        DB::table('afspraken')->insert([
            'patient_id' => 2,
            'medewerker_id' => 1,
            'start_tijd' => '2026-12-02 11:00:00',
            'eind_tijd' => '2026-12-02 11:30:00',
            'status' => 'bevestigd',
        ]);

        $this->actingAs($admin)
            ->from(route('afspraken.edit', 7))
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-02',
                'tijdstip' => '10:45',
                'eind_tijd' => '11:15',
                'medewerker_id' => 1,
                'klant_id' => 3,
            ])
            ->assertRedirect(route('afspraken.edit', 7))
            ->assertSessionHasErrors([
                'tijdstip' => 'Deze medewerker heeft al een afspraak op het gekozen tijdstip.',
            ]);

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'start_tijd' => '2026-12-02 10:00:00',
            'eind_tijd' => '2026-12-02 10:30:00',
            'status' => 'bevestigd',
        ]);
    }

    public function test_update_of_an_appointment_deleted_by_another_user_shows_not_found_and_saves_nothing(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get(route('afspraken.edit', 7))
            ->assertOk();

        DB::table('afspraken')->where('id', 7)->delete();

        $this->actingAs($admin)
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-03',
                'tijdstip' => '11:00',
                'eind_tijd' => '11:30',
                'medewerker_id' => 2,
                'opmerking' => 'Gewijzigde gegevens',
            ])
            ->assertRedirect(route('afspraken.overzicht'))
            ->assertSessionHas('melding', 'Afspraak niet gevonden');

        $this->assertDatabaseMissing('afspraken', ['id' => 7]);
        $this->assertDatabaseCount('afspraken', 6);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht'))
            ->assertOk()
            ->assertSee('<p class="fout" role="alert">Afspraak niet gevonden</p>', false);
    }

    public function test_employee_can_edit_and_update_an_appointment_without_changing_its_patient(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.edit', 7))
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee('<h1>Afspraak wijzigen</h1>', false);

        $this->actingAs($employee)
            ->put(route('afspraken.update', 7), [
                'datum' => '2026-12-02',
                'tijdstip' => '10:15',
                'eind_tijd' => '10:45',
                'medewerker_id' => 1,
                'klant_id' => 3,
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertSessionHas('melding', 'Afspraak Gewijzigd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'patient_id' => 2,
            'start_tijd' => '2026-12-02 10:15:00',
            'eind_tijd' => '2026-12-02 10:45:00',
            'status' => 'verzet',
        ]);
    }

    public function test_employee_can_cancel_an_appointment(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->patch(route('afspraken.cancel', 7))
            ->assertRedirect(route('afspraken.overzicht'))
            ->assertSessionHas('melding', 'Afspraak Geannuleerd');

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'status' => 'geannuleerd',
        ]);
    }

    public function test_date_availability_returns_only_working_employees_and_their_booked_times(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        DB::table('afspraken')->insert([
            'patient_id' => 1,
            'medewerker_id' => 1,
            'start_tijd' => '2026-12-02 11:00:00',
            'eind_tijd' => '2026-12-02 11:30:00',
            'status' => 'geannuleerd',
        ]);

        DB::table('afspraken')->insert([
            'patient_id' => 2,
            'medewerker_id' => 2,
            'start_tijd' => '2026-12-02 10:00:00',
            'eind_tijd' => '2026-12-02 10:30:00',
            'status' => 'bevestigd',
        ]);

        $this->actingAs($admin)
            ->getJson(route('afspraken.beschikbaarheid', ['datum' => '2026-12-02']))
            ->assertOk()
            ->assertJsonCount(3, 'medewerkers')
            ->assertJsonPath('medewerkers.0.afspraken', [
                ['medewerker_id' => 2, 'begin' => '10:00', 'eind' => '10:30'],
            ])
            ->assertJsonPath('medewerkers.2.id', 1)
            ->assertJsonPath('medewerkers.2.diensten.0.begin', '08:30')
            ->assertJsonPath('medewerkers.2.afspraken', [
                ['medewerker_id' => 1, 'begin' => '10:00', 'eind' => '10:30'],
            ]);
    }

    public function test_employee_without_a_shift_on_the_selected_day_cannot_be_chosen(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-02',
                'tijdstip' => '11:00',
                'eind_tijd' => '11:30',
                'medewerker_id' => 4,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'medewerker_id' => 'Deze medewerker is op die datum niet beschikbaar op de gekozen tijden.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_employee_appointment_overlap_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-02',
                'tijdstip' => '10:15',
                'eind_tijd' => '10:45',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'tijdstip' => 'Deze medewerker heeft al een afspraak op het gekozen tijdstip.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_appointment_creation_rejects_statuses_other_than_requested_or_confirmed(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-02',
                'tijdstip' => '11:00',
                'eind_tijd' => '11:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'geannuleerd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_past_appointment_date_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-11-26',
                'tijdstip' => '14:15',
                'eind_tijd' => '14:45',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'datum' => 'Kies vandaag of een datum in de toekomst.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_past_time_on_today_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-11-27',
                'tijdstip' => '11:59',
                'eind_tijd' => '12:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'tijdstip' => 'Kies een begintijd in de toekomst.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_future_time_today_can_be_added(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->post(route('afspraken.store'), [
                'datum' => '2026-11-27',
                'tijdstip' => '12:15',
                'eind_tijd' => '12:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W48']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('afspraken', [
            'patient_id' => 3,
            'medewerker_id' => 1,
            'start_tijd' => '2026-11-27 12:15:00',
            'eind_tijd' => '2026-11-27 12:30:00',
            'status' => 'bevestigd',
        ]);
    }

    public function test_beginning_before_opening_time_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '07:30',
                'eind_tijd' => '08:00',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'tijdstip' => 'De begintijd moet tussen 08:00 en 17:45 liggen.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_end_after_closing_time_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '17:30',
                'eind_tijd' => '18:15',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'eind_tijd' => 'De eindtijd moet uiterlijk 18:00 zijn.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_beginning_time_must_be_on_a_quarter_hour(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '10:10',
                'eind_tijd' => '10:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'tijdstip' => 'Kies een begintijd per kwartier.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_end_time_must_be_on_a_quarter_hour(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '10:15',
                'eind_tijd' => '10:20',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'eind_tijd' => 'Kies een eindtijd per kwartier.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '10:30',
                'eind_tijd' => '10:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors([
                'eind_tijd' => 'De eindtijd moet na de begintijd liggen.',
            ]);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_admin_can_add_an_appointment_and_it_appears_in_the_overview(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '08:30',
                'eind_tijd' => '09:00',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
                'opmerking' => 'Controle, graag bellen bij aankomst.',
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']));

        $this->assertDatabaseCount('afspraken', 8)
            ->assertDatabaseHas('afspraken', [
                'patient_id' => 3,
                'medewerker_id' => 1,
                'start_tijd' => '2026-12-03 08:30:00',
                'eind_tijd' => '2026-12-03 09:00:00',
                'status' => 'bevestigd',
                'opmerking' => 'Controle, graag bellen bij aankomst.',
            ]);

        $this->actingAs($admin)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49']))
            ->assertOk()
            ->assertSee('03-12-2026')
            ->assertSee('08:30')
            ->assertSee('Ahmed Yilmaz');
    }

    public function test_opmerking_cannot_exceed_database_column_length(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->from(route('afspraken.create'))
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '10:00',
                'eind_tijd' => '10:30',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
                'opmerking' => str_repeat('x', 256),
            ])
            ->assertRedirect(route('afspraken.create'))
            ->assertSessionHasErrors(['opmerking']);

        $this->assertDatabaseCount('afspraken', 7);
    }

    public function test_database_failure_when_loading_availability_returns_on_the_form_request(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        config(['database.connections.unavailable' => $this->onbeschikbareVerbinding()]);
        $this->app->instance(Toevoegen::class, (new Toevoegen)->opVerbinding('unavailable'));

        $this->actingAs($admin)
            ->getJson(route('afspraken.beschikbaarheid', ['datum' => '2026-12-02']))
            ->assertServiceUnavailable()
            ->assertJson([
                'message' => 'Geen Verbinding',
            ]);
    }

    public function test_appointment_is_not_saved_when_database_is_unavailable(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $admin = User::findOrFail(1);

        config(['database.connections.unavailable' => $this->onbeschikbareVerbinding()]);
        $this->app->instance(Toevoegen::class, (new Toevoegen)->opVerbinding('unavailable'));

        $this->actingAs($admin)
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-05',
                'tijdstip' => '14:15',
                'eind_tijd' => '14:45',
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

    public function test_database_failure_during_add_form_does_not_show_submission_error_before_posting(): void
    {
        $this->seed();
        $user = User::findOrFail(1);
        /** @var SessionGuard $guard */
        $guard = Auth::guard();
        $sessieSleutel = $guard->getName();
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
                ->assertSee('Nieuwe afspraak toevoegen')
                ->assertDontSee(Toevoegen::FOUTMELDING);
        } finally {
            config(['database.default' => $standaardVerbinding]);
        }
    }

    public function test_employee_can_open_the_add_appointment_form(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->get(route('afspraken.create'))
            ->assertOk()
            ->assertViewIs('afspraken.nieuw')
            ->assertSee('Nieuwe afspraak toevoegen');
    }

    public function test_employee_can_add_an_appointment(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $employee = User::findOrFail(2);

        $this->actingAs($employee)
            ->post(route('afspraken.store'), [
                'datum' => '2026-12-03',
                'tijdstip' => '08:30',
                'eind_tijd' => '09:00',
                'medewerker_id' => 1,
                'klant_id' => 3,
                'status' => 'bevestigd',
                'opmerking' => 'Controle door medewerker.',
            ])
            ->assertRedirect(route('afspraken.overzicht', ['week' => '2026-W49']));

        $this->assertDatabaseHas('afspraken', [
            'patient_id' => 3,
            'medewerker_id' => 1,
            'start_tijd' => '2026-12-03 08:30:00',
            'eind_tijd' => '2026-12-03 09:00:00',
            'status' => 'bevestigd',
            'opmerking' => 'Controle door medewerker.',
        ]);
    }

    public function test_patient_cannot_add_edit_cancel_or_delete_an_appointment(): void
    {
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $patient = User::findOrFail(6);

        $this->actingAs($patient)
            ->get(route('afspraken.create'))
            ->assertForbidden();

        $this->actingAs($patient)
            ->getJson(route('afspraken.beschikbaarheid', ['datum' => '2026-12-02']))
            ->assertForbidden();

        $this->actingAs($patient)
            ->post(route('afspraken.store'), [])
            ->assertForbidden();

        $this->actingAs($patient)
            ->get(route('afspraken.edit', 7))
            ->assertForbidden();

        $this->actingAs($patient)
            ->put(route('afspraken.update', 7), [])
            ->assertForbidden();

        $this->actingAs($patient)
            ->patch(route('afspraken.cancel', 7))
            ->assertForbidden();

        $this->actingAs($patient)
            ->delete(route('afspraken.destroy', 7))
            ->assertForbidden();

        $this->assertDatabaseHas('afspraken', [
            'id' => 7,
            'status' => 'bevestigd',
        ]);
    }

    public function test_database_failure_during_authentication_shows_message_instead_of_error_page(): void
    {
        $this->seed();
        $user = User::findOrFail(2);
        /** @var SessionGuard $guard */
        $guard = Auth::guard();
        $sessieSleutel = $guard->getName();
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

    public function test_patient_sees_only_their_appointments_without_employee_filter_or_admin_actions(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00'));
        $this->seed();
        $this->maakNederlandseAfspraakData();
        $patient = User::findOrFail(6);

        $this->actingAs($patient)
            ->get(route('afspraken.overzicht', ['week' => '2026-W49', 'medewerker' => 'Pieter']))
            ->assertOk()
            ->assertViewHas('afspraken', fn (Collection $afspraken): bool => $afspraken->count() === 1
                && $afspraken->first()['id'] === 6)
            ->assertViewHas('medewerkerFilter', '')
            ->assertSee('Jan Smit')
            ->assertSee('Sluiten')
            ->assertDontSee('Emma Mulder')
            ->assertDontSee('id="medewerker-week"', false)
            ->assertDontSee('id="medewerker-dag"', false)
            ->assertDontSee('Toevoegen')
            ->assertDontSee('Verwijderen')
            ->assertDontSee('Wijzigen')
            ->assertDontSee('Annuleren');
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
        Schema::dropIfExists('beschikbaarheid');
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

        Schema::create('beschikbaarheid', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('medewerker_id');
            $table->unsignedTinyInteger('dag_van_week');
            $table->time('begintijd');
            $table->time('eindtijd');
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

        DB::table('beschikbaarheid')->insert([
            ['medewerker_id' => 1, 'dag_van_week' => 1, 'begintijd' => '08:30:00', 'eindtijd' => '12:30:00'],
            ['medewerker_id' => 1, 'dag_van_week' => 1, 'begintijd' => '13:30:00', 'eindtijd' => '17:00:00'],
            ['medewerker_id' => 1, 'dag_van_week' => 3, 'begintijd' => '08:30:00', 'eindtijd' => '12:30:00'],
            ['medewerker_id' => 1, 'dag_van_week' => 3, 'begintijd' => '13:30:00', 'eindtijd' => '17:00:00'],
            ['medewerker_id' => 1, 'dag_van_week' => 4, 'begintijd' => '08:30:00', 'eindtijd' => '17:00:00'],
            ['medewerker_id' => 1, 'dag_van_week' => 5, 'begintijd' => '08:30:00', 'eindtijd' => '12:30:00'],
            ['medewerker_id' => 2, 'dag_van_week' => 3, 'begintijd' => '09:00:00', 'eindtijd' => '17:00:00'],
            ['medewerker_id' => 3, 'dag_van_week' => 3, 'begintijd' => '09:00:00', 'eindtijd' => '17:00:00'],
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
