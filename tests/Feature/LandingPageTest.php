<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_landing_page(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_authenticated_user_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_guest_sees_landing_content_and_login_links(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('<title>NiagaKu — Dashboard Penjualan Multi-Kanal</title>', false)
            ->assertSee('Jualan di banyak kanal. Angkanya tetap satu cerita.')
            ->assertSee('Pratinjau dashboard dengan data contoh')
            ->assertSee('Rp24.850.000')
            ->assertSee('id="fitur"', false)
            ->assertSee('id="cara-kerja"', false)
            ->assertSee('id="tanya-jawab"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('catalog.index').'"', false)
            ->assertSee('Lihat katalog')
            ->assertSee('Yang penting terlihat, dalam satu pandangan.')
            ->assertSee('Mulai dari transaksi hari ini.')
            ->assertSee('&copy; '.date('Y').' NiagaKu', false);
    }

    public function test_landing_faq_is_native_and_page_has_no_javascript(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $view = file_get_contents(resource_path('views/welcome.blade.php'));

        $this->assertSame(3, substr_count($html, '<details'));
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('resources/js/app.js', $view);
        $this->assertStringContainsString('Belum. NiagaKu belum melakukan sinkronisasi otomatis dengan marketplace.', $html);
    }
}
