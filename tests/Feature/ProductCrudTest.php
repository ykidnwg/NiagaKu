<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private function storeFor(User $user, string $name = 'Toko Uji'): Store
    {
        return Store::create([
            'owner_id' => $user->id,
            'name' => $name,
        ]);
    }

    public function test_guest_is_redirected_from_products(): void
    {
        $this->get('/produk')->assertRedirect('/login');
        $this->post('/produk')->assertRedirect('/login');
    }

    public function test_index_lists_only_own_active_products(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        $visible = Product::create([
            'store_id' => $store->id,
            'name' => 'Parfum Melati',
            'price' => 85000,
            'stock' => 12,
            'min_stock' => 5,
        ]);

        $deleted = Product::create([
            'store_id' => $store->id,
            'name' => 'Produk Arsip',
            'price' => 10000,
            'stock' => 2,
            'min_stock' => 5,
        ]);
        $deleted->delete();

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherProduct = Product::create([
            'store_id' => $otherStore->id,
            'name' => 'Produk Toko Lain',
            'price' => 20000,
            'stock' => 7,
            'min_stock' => 5,
        ]);

        $this->actingAs($user)
            ->get('/produk')
            ->assertOk()
            ->assertSee($visible->name)
            ->assertDontSee('Produk Arsip')
            ->assertDontSee($otherProduct->name);
    }

    public function test_index_searches_products_by_name(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        Product::create([
            'store_id' => $store->id,
            'name' => 'Parfum Melati',
            'price' => 85000,
            'stock' => 12,
            'min_stock' => 5,
        ]);

        Product::create([
            'store_id' => $store->id,
            'name' => 'Sabun Sereh',
            'price' => 25000,
            'stock' => 8,
            'min_stock' => 5,
        ]);

        $this->actingAs($user)
            ->get('/produk?search=parfum')
            ->assertOk()
            ->assertSee('Parfum Melati')
            ->assertDontSee('Sabun Sereh');
    }

    public function test_index_filters_low_stock_products(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        Product::create([
            'store_id' => $store->id,
            'name' => 'Stok Menipis',
            'price' => 50000,
            'stock' => 3,
            'min_stock' => 5,
        ]);

        Product::create([
            'store_id' => $store->id,
            'name' => 'Stok Aman',
            'price' => 50000,
            'stock' => 20,
            'min_stock' => 5,
        ]);

        $this->actingAs($user)
            ->get('/produk?lowStock=1')
            ->assertOk()
            ->assertSee('Stok Menipis')
            ->assertDontSee('Stok Aman');
    }

    public function test_create_form_is_accessible(): void
    {
        $user = User::factory()->create();
        $this->storeFor($user);

        $this->actingAs($user)
            ->get('/produk/baru')
            ->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee('Nama Produk')
            ->assertSee('Batas Minimum Stok');
    }

    public function test_user_can_create_a_product_for_their_store(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        $this->actingAs($user)
            ->post('/produk', [
                'name' => 'Parfum Baru',
                'category' => 'Parfum',
                'price' => 90000,
                'stock' => 10,
                'min_stock' => 3,
            ])
            ->assertRedirect('/produk')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('products', [
            'store_id' => $store->id,
            'name' => 'Parfum Baru',
            'category' => 'Parfum',
            'price' => 90000,
            'stock' => 10,
            'min_stock' => 3,
            'is_active' => true,
        ]);
    }

    public function test_product_can_be_hidden_from_catalog(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        $this->actingAs($user)->post('/produk', [
            'name' => 'Produk Nonaktif',
            'price' => 10000,
            'stock' => 1,
            'min_stock' => 1,
            'is_active' => '0',
        ])->assertRedirect('/produk');

        $this->assertDatabaseHas('products', [
            'store_id' => $store->id,
            'name' => 'Produk Nonaktif',
            'is_active' => false,
        ]);
    }

    public function test_negative_price_is_rejected_per_field(): void
    {
        $user = User::factory()->create();
        $this->storeFor($user);

        $this->actingAs($user)
            ->post('/produk', [
                'name' => 'Harga Salah',
                'price' => -1,
                'stock' => 5,
                'min_stock' => 2,
            ])
            ->assertSessionHasErrors('price');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_user_can_update_their_product(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);

        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Nama Lama',
            'price' => 50000,
            'stock' => 5,
            'min_stock' => 2,
        ]);

        $this->actingAs($user)
            ->put("/produk/{$product->id}", [
                'name' => 'Nama Baru',
                'category' => 'Baru',
                'price' => 65000,
                'stock' => 9,
                'min_stock' => 4,
            ])
            ->assertRedirect('/produk');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Nama Baru',
            'price' => 65000,
            'stock' => 9,
            'min_stock' => 4,
        ]);
    }

    public function test_user_cannot_update_another_stores_product(): void
    {
        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherProduct = Product::create([
            'store_id' => $otherStore->id,
            'name' => 'Milik Orang Lain',
            'price' => 50000,
            'stock' => 5,
            'min_stock' => 2,
        ]);

        $user = User::factory()->create();
        $this->storeFor($user);

        $this->actingAs($user)
            ->put("/produk/{$otherProduct->id}", [
                'name' => 'Dicuri',
                'price' => 1,
                'stock' => 1,
                'min_stock' => 1,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $otherProduct->id,
            'name' => 'Milik Orang Lain',
        ]);
    }

    public function test_deleting_a_product_soft_deletes_it_and_keeps_transactions(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = Channel::create([
            'store_id' => $store->id,
            'code' => 'shopee',
            'name' => 'Shopee',
        ]);
        $product = Product::create([
            'store_id' => $store->id,
            'name' => 'Produk Terjual',
            'price' => 50000,
            'stock' => 10,
            'min_stock' => 2,
        ]);
        $transaction = Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'transaction_date' => now()->toDateString(),
            'total_amount' => 50000,
        ]);
        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 50000,
            'subtotal' => 50000,
        ]);

        $this->actingAs($user)
            ->delete("/produk/{$product->id}")
            ->assertRedirect('/produk');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('transaction_items', ['product_id' => $product->id]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_user_cannot_delete_another_stores_product(): void
    {
        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherProduct = Product::create([
            'store_id' => $otherStore->id,
            'name' => 'Milik Orang Lain',
            'price' => 50000,
            'stock' => 5,
            'min_stock' => 2,
        ]);

        $user = User::factory()->create();
        $this->storeFor($user);

        $this->actingAs($user)
            ->delete("/produk/{$otherProduct->id}")
            ->assertNotFound();

        $this->assertNotSoftDeleted('products', ['id' => $otherProduct->id]);
    }
}
