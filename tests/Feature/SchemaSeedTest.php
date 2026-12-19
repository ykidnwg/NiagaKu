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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchemaSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_one_schema_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'password_hash'));
        $this->assertFalse(Schema::hasColumn('users', 'password'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));

        $this->assertTrue(Schema::hasColumn('sessions', 'user_id'));

        foreach (['stores', 'channels', 'products', 'imports', 'transactions', 'transaction_items'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} is missing.");
        }

        $this->assertTrue(Schema::hasColumns('stores', ['id', 'owner_id', 'name', 'whatsapp_number', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('channels', ['id', 'store_id', 'code', 'name', 'is_active']));
        $this->assertFalse(Schema::hasColumn('channels', 'created_at'));
        $this->assertTrue(Schema::hasColumns('products', ['id', 'store_id', 'name', 'category', 'price', 'stock', 'min_stock', 'is_active', 'deleted_at', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('imports', ['id', 'store_id', 'channel_id', 'file_name', 'total_rows', 'success_rows', 'duplicate_rows', 'failed_rows', 'created_at']));
        $this->assertFalse(Schema::hasColumn('imports', 'updated_at'));
        $this->assertTrue(Schema::hasColumns('transactions', ['id', 'store_id', 'channel_id', 'import_id', 'transaction_date', 'external_order_id', 'dedupe_key', 'total_amount', 'note', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('transaction_items', ['id', 'transaction_id', 'product_id', 'quantity', 'unit_price', 'subtotal']));
    }

    public function test_seed_creates_expected_data(): void
    {
        $this->seed();

        $this->assertSame(1, User::count());
        $this->assertSame(1, Store::count());
        $this->assertSame(4, Channel::count());

        $user = User::where('email', 'penjual@niagaku.test')->firstOrFail();
        $this->assertTrue(Str::isUuid($user->id));
        $this->assertTrue(Hash::check('NiagaKu123!', $user->getAuthPassword()));
        $this->assertSame('password_hash', $user->getAuthPasswordName());

        $store = Store::where('owner_id', $user->id)->firstOrFail();
        $this->assertTrue(Str::isUuid($store->id));

        $this->assertSame(
            ['shopee', 'tiktok_shop', 'tokopedia', 'whatsapp'],
            Channel::orderBy('code')->pluck('code')->all()
        );

        $this->assertGreaterThanOrEqual(3, Product::count());
        $this->assertTrue(
            Product::whereColumn('stock', '<=', 'min_stock')->exists(),
            'Seed should include at least one low-stock product.'
        );
        $this->assertTrue(Str::isUuid(Product::firstOrFail()->id));

        $this->assertGreaterThanOrEqual(1, Transaction::count());
        $this->assertGreaterThanOrEqual(1, TransactionItem::count());
        $this->assertSame(0, Transaction::where('store_id', '!=', $store->id)->count());

        $this->assertSame(0, Transaction::where('transaction_date', '<', now()->subDays(30)->toDateString())->count());

        $this->assertGreaterThanOrEqual(2, Transaction::distinct()->count('channel_id'));
        $this->assertTrue(Str::isUuid(Transaction::firstOrFail()->id));
        $this->assertTrue(Str::isUuid(TransactionItem::firstOrFail()->id));

        $this->assertTrue(
            Transaction::with('items')->get()->every(fn (Transaction $tx) => $tx->items->isNotEmpty()
                && $tx->items->sum('subtotal') === $tx->total_amount),
            'Every seeded transaction total should equal the sum of its item subtotals.'
        );

        $this->assertSame(0, Import::count());
    }

    public function test_seed_is_idempotent(): void
    {
        $this->seed();

        $counts = [
            User::count(),
            Store::count(),
            Channel::count(),
            Product::count(),
            Transaction::count(),
            TransactionItem::count(),
        ];

        $this->seed();

        $this->assertSame($counts, [
            User::count(),
            Store::count(),
            Channel::count(),
            Product::count(),
            Transaction::count(),
            TransactionItem::count(),
        ]);
    }
}
