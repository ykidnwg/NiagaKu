<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Support\StoreContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StoreContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_authenticated_users_store(): void
    {
        $user = User::factory()->create();
        $store = Store::create([
            'owner_id' => $user->id,
            'name' => 'Toko Saya',
        ]);

        $otherUser = User::factory()->create();
        Store::create([
            'owner_id' => $otherUser->id,
            'name' => 'Toko Lain',
        ]);

        $this->actingAs($user);

        $context = app(StoreContext::class);

        $this->assertTrue($context->user()->is($user));
        $this->assertTrue($context->store()->is($store));
        $this->assertSame($store->id, $context->storeId());
    }

    public function test_store_aborts_401_for_guest(): void
    {
        try {
            app(StoreContext::class)->store();
            $this->fail('Expected 401 HttpException was not thrown.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }
    }

    public function test_store_id_aborts_401_for_guest(): void
    {
        try {
            app(StoreContext::class)->storeId();
            $this->fail('Expected 401 HttpException was not thrown.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->getStatusCode());
        }
    }

    public function test_store_aborts_403_when_user_has_no_store(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        try {
            app(StoreContext::class)->store();
            $this->fail('Expected 403 HttpException was not thrown.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
