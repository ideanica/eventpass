<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Landing page publik tampil untuk tamu; pengguna login diarahkan ke dashboard.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('EventPass', false);
    }

    public function test_root_redirects_authenticated_user_to_dashboard(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Landing Tester',
            'email' => 'landing-'.\Illuminate\Support\Str::random(6).'@example.test',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role' => 'user',
        ]);

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
