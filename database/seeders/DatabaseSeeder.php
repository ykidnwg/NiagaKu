<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'penjual@niagaku.test'],
            ['name' => 'Penjual NiagaKu', 'password_hash' => Hash::make('NiagaKu123!')],
        );

        $store = Store::updateOrCreate(
            ['owner_id' => $user->id],
            ['name' => 'Toko NiagaKu', 'whatsapp_number' => '6281234567890'],
        );

        $channels = collect([
            'shopee' => 'Shopee',
            'tiktok_shop' => 'TikTok Shop',
            'tokopedia' => 'Tokopedia',
            'whatsapp' => 'WhatsApp',
        ])->map(fn (string $name, string $code) => Channel::updateOrCreate(
            ['store_id' => $store->id, 'code' => $code],
            ['name' => $name, 'is_active' => true],
        ));

        $products = collect([
            ['name' => 'Kaos Polos Katun', 'category' => 'Pakaian', 'price' => 75000, 'stock' => 3, 'min_stock' => 5],
            ['name' => 'Celana Chino', 'category' => 'Pakaian', 'price' => 125000, 'stock' => 24, 'min_stock' => 5],
            ['name' => 'Hijab Voal', 'category' => 'Aksesori', 'price' => 45000, 'stock' => 40, 'min_stock' => 10],
            ['name' => 'Tas Kanvas', 'category' => 'Aksesori', 'price' => 95000, 'stock' => 12, 'min_stock' => 5],
        ])->mapWithKeys(fn (array $data) => [
            $data['name'] => Product::updateOrCreate(
                ['store_id' => $store->id, 'name' => $data['name']],
                $data + ['is_active' => true],
            ),
        ]);

        $sales = [
            ['SEED-0001', 'shopee', 0, [['Kaos Polos Katun', 1], ['Celana Chino', 1]]],
            ['SEED-0002', 'tiktok_shop', 1, [['Hijab Voal', 2]]],
            ['SEED-0003', 'tokopedia', 3, [['Tas Kanvas', 1]]],
            ['SEED-0004', 'whatsapp', 6, [['Celana Chino', 1], ['Hijab Voal', 1]]],
            ['SEED-0005', 'shopee', 10, [['Kaos Polos Katun', 2]]],
            ['SEED-0006', 'tiktok_shop', 18, [['Tas Kanvas', 1], ['Celana Chino', 1]]],
        ];

        foreach ($sales as [$orderId, $channelCode, $daysAgo, $lines]) {
            $items = collect($lines)->map(fn (array $line) => [
                'product' => $products[$line[0]],
                'quantity' => $line[1],
            ]);

            $transaction = Transaction::updateOrCreate(
                [
                    'store_id' => $store->id,
                    'channel_id' => $channels[$channelCode]->id,
                    'external_order_id' => $orderId,
                ],
                [
                    'import_id' => null,
                    'transaction_date' => now()->subDays($daysAgo)->toDateString(),
                    'dedupe_key' => null,
                    'total_amount' => $items->sum(fn (array $item) => $item['quantity'] * $item['product']->price),
                    'note' => null,
                ],
            );

            foreach ($items as $item) {
                $transaction->items()->updateOrCreate(
                    ['product_id' => $item['product']->id],
                    [
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['product']->price,
                        'subtotal' => $item['quantity'] * $item['product']->price,
                    ],
                );
            }
        }
    }
}
