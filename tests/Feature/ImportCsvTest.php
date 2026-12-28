<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Import;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportCsvTest extends TestCase
{
    use RefreshDatabase;

    private function storeFor(User $user, string $name = 'Toko Uji'): Store
    {
        return Store::create([
            'owner_id' => $user->id,
            'name' => $name,
        ]);
    }

    private function channelFor(Store $store, string $name = 'Shopee'): Channel
    {
        return Channel::create([
            'store_id' => $store->id,
            'code' => strtolower($name),
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function productFor(Store $store, string $name, int $stock = 10): Product
    {
        return Product::create([
            'store_id' => $store->id,
            'name' => $name,
            'price' => 50000,
            'stock' => $stock,
            'min_stock' => 2,
            'is_active' => true,
        ]);
    }

    private function csv(string $content, string $name = 'laporan.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function mixedCsv(string $date): string
    {
        return implode("\n", [
            'tanggal,nama_produk,jumlah,harga_satuan,id_pesanan,keterangan',
            "{$date},Produk A,2,50000,ORD-1,Pesanan Shopee",
            "{$date},Produk B,1,30000,ORD-1,",
            "{$date},Produk A,1,45000,,Tanpa order",
            "{$date},Produk A,1,50000,ORD-OLD,Sudah ada",
            '2026-13-99,Produk A,1,50000,ORD-2,Tanggal salah',
            "{$date},Produk Hilang,1,50000,ORD-3,Produk tidak ada",
            "{$date},Produk A,0,-1000,ORD-4,Nilai salah",
            "{$date},Produk A,100,50000,ORD-5,Stok kurang",
        ])."\n";
    }

    public function test_guest_is_redirected_from_import_routes(): void
    {
        $this->get('/impor')->assertRedirect('/login');
        $this->get('/impor/template')->assertRedirect('/login');
        $this->post('/impor/pratinjau', [])->assertRedirect('/login');
        $this->post('/impor', [])->assertRedirect('/login');
        $this->post('/impor/batal', [])->assertRedirect('/login');
    }

    public function test_preview_reports_mixed_rows_without_saving_and_confirm_imports(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $productA = $this->productFor($store, 'Produk A', 20);
        $productB = $this->productFor($store, 'Produk B', 5);
        $date = now()->subDay()->toDateString();

        Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'transaction_date' => $date,
            'external_order_id' => 'ORD-OLD',
            'total_amount' => 50000,
        ]);

        $this->actingAs($user)
            ->post('/impor/pratinjau', [
                'channel_id' => $channel->id,
                'file' => $this->csv($this->mixedCsv($date)),
            ])
            ->assertRedirect('/impor')
            ->assertSessionHasNoErrors();

        $token = session('import_preview_token');
        $this->assertSame(40, strlen($token));

        $this->get('/impor')
            ->assertOk()
            ->assertSee('Pratinjau Impor')
            ->assertSee('laporan.csv')
            ->assertSee('Tanggal tidak valid')
            ->assertSee('Produk tidak ditemukan')
            ->assertSee('Stok tidak cukup');

        $this->assertDatabaseCount('imports', 0);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertSame(20, $productA->fresh()->stock);
        $this->assertSame(5, $productB->fresh()->stock);

        $this->post('/impor', ['preview_token' => $token])
            ->assertRedirect('/impor')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('imports', 1);
        $import = Import::sole();
        $this->assertSame('laporan.csv', $import->file_name);
        $this->assertSame(8, $import->total_rows);
        $this->assertSame(3, $import->success_rows);
        $this->assertSame(1, $import->duplicate_rows);
        $this->assertSame(4, $import->failed_rows);

        $imported = Transaction::where('import_id', $import->id)->orderBy('external_order_id')->get();
        $this->assertCount(2, $imported);

        $order = $imported->firstWhere('external_order_id', 'ORD-1');
        $this->assertNotNull($order);
        $this->assertSame(130000, $order->total_amount);
        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $order->id,
            'product_id' => $productA->id,
            'quantity' => 2,
            'unit_price' => 50000,
            'subtotal' => 100000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $order->id,
            'product_id' => $productB->id,
            'quantity' => 1,
            'unit_price' => 30000,
            'subtotal' => 30000,
        ]);

        $fallback = $imported->firstWhere('external_order_id', null);
        $this->assertNotNull($fallback);
        $this->assertNotNull($fallback->dedupe_key);
        $this->assertSame(45000, $fallback->total_amount);
        $this->assertCount(1, $fallback->items);

        $this->assertSame(17, $productA->fresh()->stock);
        $this->assertSame(4, $productB->fresh()->stock);
        $this->assertDatabaseCount('transactions', 3);

        $this->get('/impor')
            ->assertOk()
            ->assertSee('Impor Selesai')
            ->assertDontSee('Pratinjau Impor');
    }

    public function test_reimport_marks_all_existing_rows_as_duplicates(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $productA = $this->productFor($store, 'Produk A', 20);
        $this->productFor($store, 'Produk B', 5);
        $date = now()->subDay()->toDateString();

        Transaction::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'transaction_date' => $date,
            'external_order_id' => 'ORD-OLD',
            'total_amount' => 50000,
        ]);

        $file = $this->mixedCsv($date);
        $this->actingAs($user)->post('/impor/pratinjau', [
            'channel_id' => $channel->id,
            'file' => $this->csv($file),
        ]);
        $this->post('/impor', ['preview_token' => session('import_preview_token')]);

        $this->post('/impor/pratinjau', [
            'channel_id' => $channel->id,
            'file' => $this->csv($file),
        ])->assertSessionHasNoErrors();

        $this->get('/impor')
            ->assertSee('4 baris duplikat')
            ->assertSee('0 baris valid');

        $this->post('/impor', ['preview_token' => session('import_preview_token')])
            ->assertSessionHasNoErrors();

        $latest = Import::where('success_rows', 0)->sole();
        $this->assertSame(0, $latest->success_rows);
        $this->assertSame(4, $latest->duplicate_rows);
        $this->assertSame(4, $latest->failed_rows);
        $this->assertDatabaseCount('transactions', 3);
        $this->assertSame(17, $productA->fresh()->stock);
    }

    public function test_cancel_discards_preview_without_saving(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $this->productFor($store, 'Produk A', 20);
        $date = now()->subDay()->toDateString();

        $this->actingAs($user)->post('/impor/pratinjau', [
            'channel_id' => $channel->id,
            'file' => $this->csv($this->mixedCsv($date)),
        ]);

        $this->post('/impor/batal')
            ->assertRedirect('/impor')
            ->assertSessionMissing('import_preview_token');

        $this->get('/impor')->assertDontSee('Pratinjau Impor');
        $this->assertDatabaseCount('imports', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_wrong_headers_and_foreign_channel_are_rejected(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $foreignChannel = $this->channelFor($otherStore);

        $this->actingAs($user)
            ->post('/impor/pratinjau', [
                'channel_id' => $foreignChannel->id,
                'file' => $this->csv("foo,bar\n1,2\n"),
            ])
            ->assertSessionHasErrors(['channel_id']);

        $ownChannel = $this->channelFor($store);
        $this->post('/impor/pratinjau', [
            'channel_id' => $ownChannel->id,
            'file' => $this->csv("foo,bar\n1,2\n"),
        ])->assertSessionHasErrors('file');

        $this->assertStringContainsString(
            'Format kolom tidak dikenali',
            session('errors')->first('file'),
        );
        $this->assertNull(session('import_preview_token'));
    }

    public function test_tenant_cannot_confirm_another_stores_preview(): void
    {
        $owner = User::factory()->create();
        $store = $this->storeFor($owner);
        $channel = $this->channelFor($store);
        $this->productFor($store, 'Produk A', 20);
        $date = now()->subDay()->toDateString();

        $this->actingAs($owner)->post('/impor/pratinjau', [
            'channel_id' => $channel->id,
            'file' => $this->csv($this->mixedCsv($date)),
        ]);
        $token = session('import_preview_token');

        $otherUser = User::factory()->create();
        $this->storeFor($otherUser, 'Toko Lain');

        $this->actingAs($otherUser)
            ->post('/impor', ['preview_token' => $token])
            ->assertSessionHasErrors('preview_token');

        $this->assertDatabaseCount('imports', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_history_is_scoped_to_store_and_template_downloads(): void
    {
        $user = User::factory()->create();
        $store = $this->storeFor($user);
        $channel = $this->channelFor($store);
        $otherStore = $this->storeFor(User::factory()->create(), 'Toko Lain');
        $otherChannel = $this->channelFor($otherStore);

        Import::create([
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'file_name' => 'milik-sendiri.csv',
            'total_rows' => 2,
            'success_rows' => 1,
            'duplicate_rows' => 1,
            'failed_rows' => 0,
        ]);
        Import::create([
            'store_id' => $otherStore->id,
            'channel_id' => $otherChannel->id,
            'file_name' => 'milik-orang-lain.csv',
            'total_rows' => 1,
            'success_rows' => 1,
            'duplicate_rows' => 0,
            'failed_rows' => 0,
        ]);

        $this->actingAs($user)
            ->get('/impor')
            ->assertOk()
            ->assertSee('Riwayat Impor')
            ->assertSee('milik-sendiri.csv')
            ->assertDontSee('milik-orang-lain.csv');

        $this->get('/impor/template')
            ->assertOk()
            ->assertDownload('template-impor-niagaku.csv')
            ->assertSee('tanggal,nama_produk,jumlah,harga_satuan,id_pesanan,keterangan');
    }
}
