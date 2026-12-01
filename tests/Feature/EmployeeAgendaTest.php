<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_switch_to_the_next_week_and_only_see_their_own_appointments(): void
    {
        $this->seed();
        $employee = User::where('email', 'p.jansen@tandarts.nl')->firstOrFail();
        $this->travelTo(Carbon::parse('2026-11-23 10:00'));
        $this->actingAs($employee);

        $this->get(route('agenda.index'))
            ->assertOk()
            ->assertSee('Dinsdag 24 november')
            ->assertSee('Sophie van Dijk')
            ->assertDontSee('Daan Meijer')
            ->assertSee(route('agenda.index', ['date' => '2026-11-30', 'view' => 'week']));

        $this->get(route('agenda.index', ['date' => '2026-11-30', 'view' => 'week']))
            ->assertOk()
            ->assertSee('Woensdag 2 december')
            ->assertSee('Emma Mulder')
            ->assertDontSee('Jan Smit')
            ->assertDontSee('Sophie van Dijk');
    }

    public function test_employee_can_open_one_day_from_the_week_view(): void
    {
        $this->seed();
        $employee = User::where('email', 'p.jansen@tandarts.nl')->firstOrFail();

        $response = $this->actingAs($employee)
            ->get(route('agenda.index', ['date' => '2026-11-24', 'view' => 'day']));

        $response->assertOk()
            ->assertSee('Dinsdag 24 november')
            ->assertSee('Sophie van Dijk')
            ->assertDontSee('Woensdag 25 november')
            ->assertSee('Volgende dag');
    }

    public function test_employee_gets_a_403_for_a_colleagues_agenda(): void
    {
        $this->seed();
        $employee = User::where('email', 'p.jansen@tandarts.nl')->firstOrFail();
        $colleague = User::where('email', 'l.bakker@tandarts.nl')->firstOrFail()->employee;

        $response = $this->actingAs($employee)
            ->get(route('agenda.index', ['employeeId' => $colleague->id, 'date' => '2026-11-25']));

        $response->assertForbidden()
            ->assertDontSee('Daan Meijer');

        $this->get(route('agenda.index'))
            ->assertOk()
            ->assertSee(route('agenda.index', ['employeeId' => $colleague->id]));
    }

    public function test_patient_cannot_open_the_agenda(): void
    {
        $this->seed();
        $patient = User::where('email', 'jan.smit@mail.nl')->firstOrFail();

        $this->actingAs($patient)->get(route('agenda.index'))->assertForbidden();
    }

    public function test_invalid_agenda_filters_redirect_to_the_default_agenda(): void
    {
        $this->seed();
        $employee = User::where('email', 'p.jansen@tandarts.nl')->firstOrFail();

        $response = $this->actingAs($employee)
            ->get(route('agenda.index', ['date' => '2026-02-30', 'view' => 'year']));

        $response->assertRedirect(route('agenda.index'))->assertSessionHasErrors(['date', 'view']);
    }
}
