<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_homepage_displays_the_welcome_page_for_guests(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('Tandartspraktijk SmilePro')
            ->assertSee('Openingstijden')
            ->assertSee('Contact en afspraken')
            ->assertSee('href="#contact">Afspraak maken', false);
    }

    public function test_the_homepage_displays_the_welcome_page_for_authenticated_users(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/')
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('href="'.route('dashboard').'">Dashboard', false);
    }

    public function test_an_unknown_page_returns_a_404_with_a_link_to_the_homepage(): void
    {
        $this->get('/bestaat-niet')
            ->assertNotFound()
            ->assertSee('Pagina niet gevonden')
            ->assertSee('href="'.route('home').'">Terug naar de homepage', false);
    }
}
