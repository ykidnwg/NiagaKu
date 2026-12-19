<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Email')
            ->assertSee('Kata Sandi');
    }

    public function test_authenticated_user_is_redirected_from_login_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'penjual@example.test',
            'password_hash' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'penjual@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_to_intended_url(): void
    {
        User::factory()->create([
            'email' => 'penjual@example.test',
            'password_hash' => 'rahasia123',
        ]);

        $this->get('/dashboard?periode=bulan')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'penjual@example.test',
            'password' => 'rahasia123',
        ])->assertRedirect('http://localhost/dashboard?periode=bulan');

        $this->assertAuthenticated();
    }

    public function test_login_with_wrong_password_shows_generic_error(): void
    {
        User::factory()->create([
            'email' => 'penjual@example.test',
            'password_hash' => 'rahasia123',
        ]);

        $this->from('/login')
            ->followingRedirects()
            ->post('/login', [
                'email' => 'penjual@example.test',
                'password' => 'salah',
            ])
            ->assertOk()
            ->assertSee('Email atau kata sandi salah.');

        $this->assertGuest();
    }

    public function test_login_with_unknown_email_shows_same_generic_error(): void
    {
        $this->from('/login')
            ->followingRedirects()
            ->post('/login', [
                'email' => 'tidak-ada@example.test',
                'password' => 'rahasia123',
            ])
            ->assertSee('Email atau kata sandi salah.');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'penjual@example.test',
            'password_hash' => 'rahasia123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'penjual@example.test',
                'password' => 'salah',
            ])->assertRedirect('/login');
        }

        $this->post('/login', [
            'email' => 'penjual@example.test',
            'password' => 'salah',
        ])->assertStatus(429);

        $this->assertGuest();
    }
}
