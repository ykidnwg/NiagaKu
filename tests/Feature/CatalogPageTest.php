<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    private function makeStore(array $attributes = []): Store
    {
        return Store::create(array_merge([
            'owner_id' => User::factory()->create()->id,
            'name' => 'Toko Wangi',
            'whatsapp_number' => '0812-3456-7890',
        ], $attributes));
    }

    private function makeProduct(Store $store, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'store_id' => $store->id,
            'name' => 'Parfum Melati',
            'category' => 'Parfum',
            'price' => 85000,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ], $attributes));
    }

    public function test_guest_can_view_public_catalog_with_only_active_products(): void
    {
        $store = $this->makeStore();

        $visible = $this->makeProduct($store, ['name' => 'Parfum Melati']);
        $outOfStock = $this->makeProduct($store, ['name' => 'Sabun Sereh', 'stock' => 0]);
        $inactive = $this->makeProduct($store, ['name' => 'Lilin Rahasia', 'is_active' => false]);

        $deleted = $this->makeProduct($store, ['name' => 'Produk Arsip']);
        $deleted->delete();

        $otherStore = $this->makeStore(['name' => 'Toko Lain']);
        $otherProduct = $this->makeProduct($otherStore, ['name' => 'Produk Toko Lain']);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('Toko Wangi')
            ->assertSee($visible->name)
            ->assertSee('Rp85.000')
            ->assertSee($outOfStock->name)
            ->assertSee('Habis')
            ->assertSee('value="'.$outOfStock->id.'" disabled', false)
            ->assertDontSee($inactive->name)
            ->assertDontSee($deleted->name)
            ->assertDontSee($otherProduct->name);
    }

    public function test_guest_can_build_whatsapp_order_with_selected_products(): void
    {
        $store = $this->makeStore(['whatsapp_number' => '+62 812-3456-7890']);
        $parfum = $this->makeProduct($store, ['name' => 'Parfum Melati', 'price' => 85000]);
        $sabun = $this->makeProduct($store, ['name' => 'Sabun Sereh', 'price' => 25000]);

        $response = $this->get('/katalog/pesan?'.http_build_query([
            'products' => [$parfum->id, $sabun->id],
        ]));

        $response->assertRedirect();

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $location);

        $message = rawurldecode((string) parse_url($location, PHP_URL_QUERY));

        $this->assertStringContainsString('Halo Toko Wangi', $message);
        $this->assertStringContainsString('Parfum Melati', $message);
        $this->assertStringContainsString('Rp85.000', $message);
        $this->assertStringContainsString('Sabun Sereh', $message);
        $this->assertStringContainsString('Rp25.000', $message);
        $this->assertStringContainsString('Total perkiraan: Rp110.000', $message);
    }

    public function test_order_rejects_inactive_out_of_stock_deleted_and_foreign_products(): void
    {
        $store = $this->makeStore();
        $valid = $this->makeProduct($store, ['name' => 'Produk Valid']);
        $inactive = $this->makeProduct($store, ['name' => 'Produk Nonaktif', 'is_active' => false]);
        $outOfStock = $this->makeProduct($store, ['name' => 'Produk Habis', 'stock' => 0]);
        $deleted = $this->makeProduct($store, ['name' => 'Produk Terhapus']);
        $deleted->delete();

        $otherStore = $this->makeStore(['name' => 'Toko Lain']);
        $otherProduct = $this->makeProduct($otherStore, ['name' => 'Produk Toko Lain']);

        foreach ([$inactive, $outOfStock, $deleted, $otherProduct] as $invalid) {
            $this->from('/katalog')
                ->get('/katalog/pesan?'.http_build_query([
                    'products' => [$valid->id, $invalid->id],
                ]))
                ->assertRedirect('/katalog')
                ->assertSessionHasErrors('products');
        }
    }

    public function test_order_requires_at_least_one_product(): void
    {
        $this->makeStore();

        $this->from('/katalog')
            ->get('/katalog/pesan')
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('products');
    }

    public function test_order_rejects_when_store_has_no_whatsapp_number(): void
    {
        $store = $this->makeStore(['whatsapp_number' => null]);
        $product = $this->makeProduct($store);

        $this->from('/katalog')
            ->get('/katalog/pesan?'.http_build_query(['products' => [$product->id]]))
            ->assertRedirect('/katalog')
            ->assertSessionHasErrors('products');
    }
}
