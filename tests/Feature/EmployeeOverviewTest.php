<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_staff_details_without_passwords(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@tandarts.nl')->firstOrFail();
        $dentist = User::where('email', 'p.jansen@tandarts.nl')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('employees.index'));

        $response->assertOk()
            ->assertSee('Pieter Jansen')
            ->assertSee('Tandarts')
            ->assertSee('p.jansen@tandarts.nl')
            ->assertSee('l.bakker@tandarts.nl')
            ->assertDontSee('wachtwoord')
            ->assertDontSee($dentist->getAuthPassword());
    }

    public function test_patient_gets_a_403_without_staff_details(): void
    {
        $this->seed();
        $patient = User::where('email', 'jan.smit@mail.nl')->firstOrFail();

        $response = $this->actingAs($patient)->get(route('employees.index'));

        $response->assertForbidden()
            ->assertSee('Geen toegang (403)')
            ->assertDontSee('p.jansen@tandarts.nl');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Medewerkers bekijken');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('employees.index'))->assertRedirect(route('login'));
    }
}
