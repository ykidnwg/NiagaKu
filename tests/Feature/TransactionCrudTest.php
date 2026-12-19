<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Import;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function storeFor(User $user, string $name = 'Toko Uji'): Store
    {
        return Store::create([
            'owner_id' => $user->id,
            'name' => $name,
        ]);
    }

    private function channelFor(Store $store, string $code = 'shopee', string $name = 'Shopee'): Channel
    {
        return Channel::create([
            'store_id' => $store->id,
            'code' => $code,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function productFor(Store $store, string $name, int $price = 50000, int $stock = 10, bool $active = true): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'name' => $name,
            'price' => $price,
            'stock' => $stock,
            'min_stock' => 2,
            'is_active' => $active,
        ]);
    }

    private function recordSale(
        Store $store,
        Channel $channel,
        Product $product,
        int $quantity,
        int $unitPrice,
        string $date,
        ?string $note = null,
        ?string $importId = null,
    ): Transaction {
        $transaction = Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'import_id' => $importId,
            'transaction_date' => $date,
            'total_amount' => $quantity * $unitPrice,
            'note' => $note,
        ]);

        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $quantity * $unitPrice,
        ]);

        $product->decrement('stock', $quantity);

        return $transaction;
    }

    /**
     * @param  array<int, array{0: Product, 1: int, 2: int}>  $lines
     */
    private function recordMultiSale(Store $store, Channel $channel, array $lines, string $date): Transaction
    {
        $total = 0;
        foreach ($lines as [$product, $quantity, $unitPrice]) {
            $total += $quantity * $unitPrice;
        }

        $transaction = Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'transaction_date' => $date,
            'total_amount' => $total,
        ]);

        foreach ($lines as [$product, $quantity, $unitPrice]) {
            TransactionItem::create([
                'transaction_id' => $transaction->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $quantity * $unitPrice,
            ]);
            $product->decrement('stock', $quantity);
        }

        return $transaction;
    }

    public function test_guest_is_redirected_from_transactions(): void
    {
        $id = (string) Str::uuid();

        $this->get('/transaksi')->assertRedirect('/login');
        $this->get('/transaksi/baru')->assertRedirect('/login');
        $this->post('/transaksi', [])->assertRedirect('/login');
        $this->get("/transaksi/{$id}/ubah")->assertRedirect('/login');
        $this->put("/transaksi/{$id}", [])->assertRedirect('/login');
        $this->delete("/transaksi/{$id}")->assertRedirect('/login');
    }

    public function test_index_lists_only_own_transactions_with_source_and_total(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);

        $this->recordSale($store, $channel, $product, 2, 50000, '2026-12-19', 'Pesanan pertama');

        $import = Import::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'file_name' => 'penjualan.csv',
            'total_rows' => 1,
            'success_rows' => 1,
            'duplicate_rows' => 0,
            'failed_rows' => 0,
        ]);
        $importedProduct = $this->productFor($store, 'Produk Impor', 30000, 10);
        $this->recordSale($store, $channel, $importedProduct, 1, 30000, '2026-12-18', null, $import->id);

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore);
        $otherProduct = $this->productFor($otherStore, 'Produk Toko Lain', 999000, 10);
        $this->recordSale($otherStore, $otherChannel, $otherProduct, 1, 999000, '2026-12-19');

        $this->actingAs($user)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('Parfum Melati')
            ->assertSee('Produk Impor')
            ->assertSee('Rp100.000')
            ->assertSee('Manual')
            ->assertSee('Impor')
            ->assertSee('19 Des 2026')
            ->assertDontSee('Produk Toko Lain')
            ->assertDontSee('Rp999.000');
    }

    public function test_index_searches_product_names_and_notes(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $shopee = $this->channelFor($store);
        $whatsapp = $this->channelFor($store, 'whatsapp', 'WhatsApp');
        $parfum = $this->productFor($store, 'Parfum Melati');
        $sabun = $this->productFor($store, 'Sabun Sereh');

        $this->recordSale($store, $shopee, $parfum, 1, 85000, '2026-12-19', 'Pelanggan tetap');
        $this->recordSale($store, $whatsapp, $sabun, 2, 25000, '2026-12-19', 'Hadiah');

        $this->actingAs($user)
            ->get('/transaksi?search=Parfum')
            ->assertOk()
            ->assertSee('Parfum Melati')
            ->assertDontSee('Sabun Sereh');

        $this->actingAs($user)
            ->get('/transaksi?search=Hadiah')
            ->assertOk()
            ->assertSee('Sabun Sereh')
            ->assertDontSee('Parfum Melati');

        $this->actingAs($user)
            ->get('/transaksi?search=tidakada')
            ->assertOk()
            ->assertSee('Tidak ada transaksi yang cocok');
    }

    public function test_index_filters_by_channel_and_total_follows_filter(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $shopee = $this->channelFor($store);
        $whatsapp = $this->channelFor($store, 'whatsapp', 'WhatsApp');
        $shopeeProduct = $this->productFor($store, 'Produk Shopee');
        $whatsappProduct = $this->productFor($store, 'Produk WhatsApp');

        $this->recordSale($store, $shopee, $shopeeProduct, 2, 50000, '2026-12-19');
        $this->recordSale($store, $whatsapp, $whatsappProduct, 1, 50000, '2026-12-19');

        $this->actingAs($user)
            ->get("/transaksi?channel_id={$whatsapp->id}")
            ->assertOk()
            ->assertSee('Produk WhatsApp')
            ->assertDontSee('Produk Shopee')
            ->assertSee('Rp50.000')
            ->assertDontSee('Rp150.000')
            ->assertDontSee('Rp100.000');

        $this->actingAs($user)
            ->get("/transaksi?channel_id={$shopee->id}")
            ->assertOk()
            ->assertSee('Produk Shopee')
            ->assertDontSee('Produk WhatsApp')
            ->assertSee('Rp100.000')
            ->assertDontSee('Rp150.000');
    }

    public function test_index_filters_by_period(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $today = $this->productFor($store, 'Produk Hari Ini');
        $thisWeek = $this->productFor($store, 'Produk Minggu Ini');
        $thisMonth = $this->productFor($store, 'Produk Bulan Ini');
        $lastMonth = $this->productFor($store, 'Produk Bulan Lalu');

        $this->recordSale($store, $channel, $today, 1, 10000, '2026-12-19');
        $this->recordSale($store, $channel, $thisWeek, 1, 10000, '2026-12-16');
        $this->recordSale($store, $channel, $thisMonth, 1, 10000, '2026-12-03');
        $this->recordSale($store, $channel, $lastMonth, 1, 10000, '2026-11-29');

        $this->actingAs($user)
            ->get('/transaksi?period=today')
            ->assertOk()
            ->assertSee('Produk Hari Ini')
            ->assertSee('19 Des 2026')
            ->assertDontSee('Produk Minggu Ini')
            ->assertDontSee('Produk Bulan Ini')
            ->assertDontSee('Produk Bulan Lalu');

        $this->actingAs($user)
            ->get('/transaksi?period=week')
            ->assertOk()
            ->assertSee('Produk Hari Ini')
            ->assertSee('Produk Minggu Ini')
            ->assertSee('16 Des 2026')
            ->assertDontSee('Produk Bulan Ini')
            ->assertDontSee('Produk Bulan Lalu');

        $this->actingAs($user)
            ->get('/transaksi?period=month')
            ->assertOk()
            ->assertSee('Produk Hari Ini')
            ->assertSee('Produk Minggu Ini')
            ->assertSee('Produk Bulan Ini')
            ->assertSee('3 Des 2026')
            ->assertDontSee('Produk Bulan Lalu')
            ->assertDontSee('29 Nov 2026');

        $this->actingAs($user)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('Produk Hari Ini')
            ->assertSee('Produk Minggu Ini')
            ->assertSee('Produk Bulan Ini')
            ->assertSee('Produk Bulan Lalu')
            ->assertSee('29 Nov 2026');
    }

    public function test_index_keeps_showing_transactions_of_soft_deleted_products(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Produk Arsip');
        $transaction = $this->recordSale($store, $channel, $product, 1, 50000, '2026-12-19');
        $product->delete();

        $this->actingAs($user)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('Produk Arsip');

        $this->actingAs($user)
            ->get("/transaksi/{$transaction->id}/ubah")
            ->assertOk()
            ->assertSee('Produk Arsip');
    }

    public function test_create_form_is_accessible_with_todays_date(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $this->channelFor($store);
        $this->productFor($store, 'Parfum Melati');

        $this->actingAs($user)
            ->get('/transaksi/baru')
            ->assertOk()
            ->assertSee('Catat Transaksi')
            ->assertSee('Parfum Melati')
            ->assertSee('Shopee')
            ->assertSee('value="2026-12-19"', false)
            ->assertSee('Simpan Transaksi')
            ->assertSee('Simpan &amp; Catat Lagi', false);
    }

    public function test_store_creates_transaction_decrements_stock_and_ignores_client_total(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store, 'whatsapp', 'WhatsApp');
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);

        $this->actingAs($user)
            ->post('/transaksi', [
                'channel_id' => $channel->id,
                'transaction_date' => '2026-12-19',
                'note' => 'Pesanan chat',
                'total_amount' => 1,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 45000],
                ],
            ])
            ->assertRedirect('/transaksi')
            ->assertSessionHas('status');

        $transaction = Transaction::sole();
        $this->assertSame($store->id, $transaction->store_id);
        $this->assertSame($channel->id, $transaction->channel_id);
        $this->assertSame('2026-12-19', $transaction->transaction_date->toDateString());
        $this->assertSame('Pesanan chat', $transaction->note);
        $this->assertNull($transaction->import_id);
        $this->assertSame(90000, $transaction->total_amount);

        $item = $transaction->items()->sole();
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame(2, $item->quantity);
        $this->assertSame(45000, $item->unit_price);
        $this->assertSame(90000, $item->subtotal);

        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_store_and_record_again_redirects_to_create_form(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);

        $this->actingAs($user)
            ->post('/transaksi', [
                'channel_id' => $channel->id,
                'transaction_date' => '2026-12-19',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 50000],
                ],
                'save_action' => 'again',
            ])
            ->assertRedirect('/transaksi/baru')
            ->assertSessionHas('status');

        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_store_rejects_quantity_above_stock_without_partial_save(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 3);

        $this->actingAs($user)
            ->post('/transaksi', [
                'channel_id' => $channel->id,
                'transaction_date' => '2026-12-19',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 50000],
                ],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertStringContainsString('Stok tidak cukup', session('errors')->first('items.0.quantity'));
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_store_validates_channel_date_quantity_and_price(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore);

        $this->actingAs($user)
            ->post('/transaksi', [
                'channel_id' => $otherChannel->id,
                'transaction_date' => '2026-12-20',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 0, 'unit_price' => -1000],
                ],
            ])
            ->assertSessionHasErrors(['channel_id', 'transaction_date', 'items.0.quantity', 'items.0.unit_price']);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_store_rejects_inactive_or_other_store_products(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $inactive = $this->productFor($store, 'Produk Nonaktif', 50000, 10, false);

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherProduct = $this->productFor($otherStore, 'Produk Toko Lain', 50000, 10);

        foreach ([$inactive->id, $otherProduct->id] as $productId) {
            $this->actingAs($user)
                ->post('/transaksi', [
                    'channel_id' => $channel->id,
                    'transaction_date' => '2026-12-19',
                    'items' => [
                        ['product_id' => $productId, 'quantity' => 1, 'unit_price' => 50000],
                    ],
                ])
                ->assertSessionHasErrors('items.0.product_id');
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(10, $inactive->fresh()->stock);
        $this->assertSame(10, $otherProduct->fresh()->stock);
    }

    public function test_update_replaces_items_adjusts_stock_and_recalculates_total(): void
    {
        $this->travelTo('2026-12-19 10:00:00');

        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $shopee = $this->channelFor($store);
        $whatsapp = $this->channelFor($store, 'whatsapp', 'WhatsApp');
        $productA = $this->productFor($store, 'Parfum Melati', 50000, 10);
        $productB = $this->productFor($store, 'Sabun Sereh', 80000, 20);
        $transaction = $this->recordSale($store, $shopee, $productA, 2, 50000, '2026-12-19', 'Catatan lama');

        $this->actingAs($user)
            ->put("/transaksi/{$transaction->id}", [
                'channel_id' => $whatsapp->id,
                'transaction_date' => '2026-12-18',
                'note' => 'Catatan baru',
                'total_amount' => 1,
                'items' => [
                    ['product_id' => $productB->id, 'quantity' => 3, 'unit_price' => 75000],
                ],
            ])
            ->assertRedirect('/transaksi')
            ->assertSessionHas('status');

        $transaction->refresh();
        $this->assertSame($whatsapp->id, $transaction->channel_id);
        $this->assertSame('2026-12-18', $transaction->transaction_date->toDateString());
        $this->assertSame('Catatan baru', $transaction->note);
        $this->assertSame(225000, $transaction->total_amount);

        $item = $transaction->items()->sole();
        $this->assertSame($productB->id, $item->product_id);
        $this->assertSame(3, $item->quantity);
        $this->assertSame(75000, $item->unit_price);
        $this->assertSame(225000, $item->subtotal);

        $this->assertSame(10, $productA->fresh()->stock);
        $this->assertSame(17, $productB->fresh()->stock);
    }

    public function test_update_preserves_and_adjusts_multi_item_transaction(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $productA = $this->productFor($store, 'Parfum Melati', 50000, 10);
        $productB = $this->productFor($store, 'Sabun Sereh', 80000, 20);
        $transaction = $this->recordMultiSale($store, $channel, [
            [$productA, 1, 50000],
            [$productB, 2, 80000],
        ], '2026-12-19');

        $this->actingAs($user)
            ->put("/transaksi/{$transaction->id}", [
                'channel_id' => $channel->id,
                'transaction_date' => '2026-12-19',
                'items' => [
                    ['product_id' => $productA->id, 'quantity' => 3, 'unit_price' => 40000],
                    ['product_id' => $productB->id, 'quantity' => 1, 'unit_price' => 80000],
                ],
            ])
            ->assertRedirect('/transaksi');

        $transaction->refresh();
        $this->assertSame(200000, $transaction->total_amount);
        $this->assertCount(2, $transaction->items);

        $itemA = $transaction->items()->where('product_id', $productA->id)->sole();
        $this->assertSame(3, $itemA->quantity);
        $this->assertSame(40000, $itemA->unit_price);
        $this->assertSame(120000, $itemA->subtotal);

        $itemB = $transaction->items()->where('product_id', $productB->id)->sole();
        $this->assertSame(1, $itemB->quantity);
        $this->assertSame(80000, $itemB->subtotal);

        $this->assertSame(7, $productA->fresh()->stock);
        $this->assertSame(19, $productB->fresh()->stock);
    }

    public function test_update_rejects_insufficient_stock_and_rolls_back(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);
        $transaction = $this->recordSale($store, $channel, $product, 2, 50000, '2026-12-19', 'Catatan lama');

        $this->actingAs($user)
            ->put("/transaksi/{$transaction->id}", [
                'channel_id' => $channel->id,
                'transaction_date' => '2026-12-19',
                'note' => 'Catatan baru',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 11, 'unit_price' => 50000],
                ],
            ])
            ->assertSessionHasErrors('items.0.quantity');

        $this->assertStringContainsString('Stok tidak cukup', session('errors')->first('items.0.quantity'));
        $this->assertSame(8, $product->fresh()->stock);

        $transaction->refresh();
        $this->assertSame(100000, $transaction->total_amount);
        $this->assertSame('Catatan lama', $transaction->note);
        $this->assertSame(2, $transaction->items()->sole()->quantity);
    }

    public function test_destroy_deletes_transaction_and_restores_stock(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $product = $this->productFor($store, 'Parfum Melati', 50000, 10);
        $transaction = $this->recordSale($store, $channel, $product, 2, 50000, '2026-12-19');

        $this->actingAs($user)
            ->delete("/transaksi/{$transaction->id}")
            ->assertRedirect('/transaksi')
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
        $this->assertDatabaseMissing('transaction_items', ['transaction_id' => $transaction->id]);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_other_stores_transactions_cannot_be_edited_updated_or_deleted(): void
    {
        $user = User::factory()->create();
        $this->storeFor($user);

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore);
        $otherProduct = $this->productFor($otherStore, 'Produk Toko Lain', 50000, 10);
        $otherTransaction = $this->recordSale($otherStore, $otherChannel, $otherProduct, 2, 50000, '2026-12-19');

        $this->actingAs($user)
            ->get("/transaksi/{$otherTransaction->id}/ubah")
            ->assertNotFound();

        $this->actingAs($user)
            ->put("/transaksi/{$otherTransaction->id}", [
                'channel_id' => $otherChannel->id,
                'transaction_date' => '2026-12-19',
                'items' => [
                    ['product_id' => $otherProduct->id, 'quantity' => 1, 'unit_price' => 50000],
                ],
            ])
            ->assertNotFound();

        $this->actingAs($user)
            ->delete("/transaksi/{$otherTransaction->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', ['id' => $otherTransaction->id]);
        $this->assertSame(8, $otherProduct->fresh()->stock);
    }
}
