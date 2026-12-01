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

    public function test_searching_for_an_unknown_page_shows_the_404_page(): void
    {
        $this->get(route('pages.search', ['pagina' => 'bestaat-niet']))
            ->assertNotFound()
            ->assertSee('Pagina niet gevonden')
            ->assertSee('Terug naar de homepage');
    }

    public function test_searching_for_a_known_page_opens_the_right_section(): void
    {
        $this->get(route('pages.search', ['pagina' => 'openingstijden']))
            ->assertRedirect(route('home').'#openingstijden');
    }
}
