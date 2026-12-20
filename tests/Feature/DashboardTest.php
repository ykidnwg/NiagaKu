<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-20 10:00:00'));
    }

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

    private function channelFor(Store $store, string $code, string $name): Channel
    {
        return Channel::create([
            'store_id' => $store->id,
            'code' => $code,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function productFor(Store $store, string $name, int $price, int $stock, int $minStock = 2): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'name' => $name,
            'price' => $price,
            'stock' => $stock,
            'min_stock' => $minStock,
            'is_active' => true,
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
    ): Transaction {
        $transaction = Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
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

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_aggregates_month_metrics_and_daily_trend(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $shopee = $this->channelFor($store, 'shopee', 'Shopee');
        $direct = $this->channelFor($store, 'direct', 'Toko Langsung');

        $parfum = $this->productFor($store, 'Parfum Melati', 50000, 20);
        $sabun = $this->productFor($store, 'Sabun Sereh', 10000, 20);
        $this->productFor($store, 'Stok Tipis', 5000, 1);

        $this->recordSale($store, $shopee, $parfum, 2, 50000, '2026-12-20', 'Pesanan pagi');
        $this->recordSale($store, $direct, $parfum, 1, 50000, '2026-12-19');
        $this->recordSale($store, $shopee, $sabun, 3, 10000, '2026-12-01');
        $this->recordSale($store, $shopee, $sabun, 9, 10000, '2026-11-30');

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore, 'shopee', 'Shopee');
        $otherProduct = $this->productFor($otherStore, 'Produk Lain', 90000, 10);
        $this->recordSale($otherStore, $otherChannel, $otherProduct, 5, 90000, '2026-12-20');

        $this->actingAs($user)
            ->get('/dashboard?period=month')
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary === [
                'revenue' => 180000,
                'transactions' => 3,
                'products_sold' => 6,
            ])
            ->assertViewHas('lowStockCount', 1)
            ->assertViewHas('trend', function (array $trend) {
                $byDate = collect($trend)->keyBy('date');

                return count($trend) === 31
                    && $trend[0]['date'] === '2026-12-01'
                    && $trend[30]['date'] === '2026-12-31'
                    && $byDate['2026-12-20']['revenue'] === 100000
                    && $byDate['2026-12-19']['revenue'] === 50000
                    && $byDate['2026-12-01']['revenue'] === 30000
                    && $byDate['2026-12-02']['revenue'] === 0;
            })
            ->assertViewHas('topProducts', function (array $topProducts) {
                return count($topProducts) === 2
                    && $topProducts[0]['name'] === 'Parfum Melati'
                    && $topProducts[0]['quantity'] === 3
                    && $topProducts[0]['revenue'] === 150000;
            })
            ->assertViewHas('recentTransactions', fn ($recent) => $recent->count() === 3
                && $recent->first()->note === 'Pesanan pagi')
            ->assertSee('Tren Penjualan')
            ->assertSee('Rp180.000')
            ->assertSee('Parfum Melati')
            ->assertSee('Shopee');
    }

    public function test_dashboard_filters_metrics_by_channel_and_period(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $shopee = $this->channelFor($store, 'shopee', 'Shopee');
        $direct = $this->channelFor($store, 'direct', 'Toko Langsung');

        $parfum = $this->productFor($store, 'Parfum Melati', 50000, 20);
        $sabun = $this->productFor($store, 'Sabun Sereh', 10000, 20);

        $this->recordSale($store, $shopee, $parfum, 2, 50000, '2026-12-20');
        $this->recordSale($store, $direct, $parfum, 1, 50000, '2026-12-19');
        $this->recordSale($store, $shopee, $sabun, 3, 10000, '2026-12-01');

        $this->actingAs($user)
            ->get('/dashboard?period=month&channel_id='.$shopee->id)
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary === [
                'revenue' => 130000,
                'transactions' => 2,
                'products_sold' => 5,
            ])
            ->assertViewHas('topProducts', fn (array $topProducts) => $topProducts[0]['name'] === 'Sabun Sereh'
                && $topProducts[0]['quantity'] === 3)
            ->assertViewHas('recentTransactions', fn ($recent) => $recent->count() === 2);

        $this->actingAs($user)
            ->get('/dashboard?period=today&channel_id='.$shopee->id)
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary === [
                'revenue' => 100000,
                'transactions' => 1,
                'products_sold' => 2,
            ])
            ->assertViewHas('trend', fn (array $trend) => count($trend) === 1
                && $trend[0]['date'] === '2026-12-20'
                && $trend[0]['revenue'] === 100000);
    }

    public function test_dashboard_ignores_channel_from_another_store(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store, 'shopee', 'Shopee');
        $product = $this->productFor($store, 'Parfum Melati', 50000, 20);
        $this->recordSale($store, $channel, $product, 1, 50000, '2026-12-20');

        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore, 'shopee', 'Shopee');

        $this->actingAs($user)
            ->get('/dashboard?period=month&channel_id='.$otherChannel->id)
            ->assertOk()
            ->assertViewHas('channelId', '')
            ->assertViewHas('summary', fn (array $summary) => $summary['revenue'] === 50000);
    }

    public function test_dashboard_limits_recent_transactions_to_five(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store, 'shopee', 'Shopee');
        $product = $this->productFor($store, 'Parfum Melati', 50000, 30);

        foreach (range(1, 6) as $day) {
            $this->recordSale($store, $channel, $product, 1, 50000, '2026-12-'.str_pad((string) $day, 2, '0', STR_PAD_LEFT));
        }

        $this->actingAs($user)
            ->get('/dashboard?period=month')
            ->assertOk()
            ->assertViewHas('recentTransactions', fn ($recent) => $recent->count() === 5
                && $recent->first()->transaction_date->toDateString() === '2026-12-06');
    }

    public function test_dashboard_shows_first_transaction_empty_state(): void
    {
        $user = User::factory()->create();
        $this->storeFor($user);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('hasAnyTransactions', false)
            ->assertViewHas('hasFilteredTransactions', false)
            ->assertViewHas('summary', fn (array $summary) => $summary === [
                'revenue' => 0,
                'transactions' => 0,
                'products_sold' => 0,
            ])
            ->assertSee('Belum ada transaksi')
            ->assertSee('Catat Transaksi');
    }

    public function test_dashboard_shows_empty_filter_state_when_period_has_no_sales(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store, 'shopee', 'Shopee');
        $product = $this->productFor($store, 'Parfum Melati', 50000, 20);
        $this->recordSale($store, $channel, $product, 1, 50000, '2026-11-15');

        $this->actingAs($user)
            ->get('/dashboard?period=month')
            ->assertOk()
            ->assertViewHas('hasAnyTransactions', true)
            ->assertViewHas('hasFilteredTransactions', false)
            ->assertSee('Tidak ada transaksi pada periode ini');
    }
}
