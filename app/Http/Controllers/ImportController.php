<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Support\StoreContext;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImportController extends Controller
{
    private const COLUMNS = ['tanggal', 'nama_produk', 'jumlah', 'harga_satuan', 'id_pesanan', 'keterangan'];

    private const CACHE_MINUTES = 30;

    public function index(Request $request, StoreContext $context): View
    {
        $store = $context->store();
        $preview = null;
        $token = $request->session()->get('import_preview_token');

        if (is_string($token) && preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            $cached = Cache::get($this->cacheKey($store->id, $token));
            if (is_array($cached) && ($cached['store_id'] ?? null) === $store->id) {
                $preview = $cached;
            } else {
                $request->session()->forget('import_preview_token');
            }
        }

        return view('imports.index', [
            'store' => $store,
            'preview' => $preview,
            'channels' => $store->channels()->where('is_active', true)->orderBy('name')->get(),
            'imports' => $store->imports()->with('channel:id,name')->latest('created_at')->paginate(10),
        ]);
    }

    public function preview(Request $request, StoreContext $context): RedirectResponse
    {
        $store = $context->store();
        $data = $request->validate([
            'channel_id' => ['required', 'uuid', Rule::exists('channels', 'id')->where('store_id', $store->id)],
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ]);

        $channel = Channel::where('store_id', $store->id)->findOrFail($data['channel_id']);
        $parsed = $this->parseCsv($data['file'], $store, $channel);

        $token = Str::random(40);
        Cache::put($this->cacheKey($store->id, $token), [
            'store_id' => $store->id,
            'channel_id' => $channel->id,
            'channel_name' => $channel->name,
            'file_name' => $data['file']->getClientOriginalName(),
            'total_rows' => $parsed['total'],
            'valid_rows' => $parsed['valid'],
            'duplicate_rows' => $parsed['duplicate'],
            'failed_rows' => count($parsed['invalid']),
            'invalid_rows' => $parsed['invalid'],
            'groups' => $parsed['groups'],
        ], now()->addMinutes(self::CACHE_MINUTES));

        $request->session()->put('import_preview_token', $token);

        return redirect()->route('imports.index');
    }

    public function store(Request $request, StoreContext $context): RedirectResponse
    {
        $store = $context->store();
        $data = $request->validate([
            'preview_token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{40}$/'],
        ]);

        $token = $data['preview_token'];
        $key = $this->cacheKey($store->id, $token);
        $preview = Cache::get($key);

        if (! is_array($preview) || ($preview['store_id'] ?? null) !== $store->id) {
            throw ValidationException::withMessages([
                'preview_token' => 'Pratinjau impor tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang file.',
            ]);
        }

        $result = DB::transaction(function () use ($store, $preview) {
            $channel = Channel::where('store_id', $store->id)->findOrFail($preview['channel_id']);
            $existingOrders = Transaction::where('store_id', $store->id)
                ->where('channel_id', $channel->id)
                ->whereNotNull('external_order_id')
                ->pluck('external_order_id')
                ->flip()
                ->all();
            $existingKeys = Transaction::where('store_id', $store->id)
                ->where('channel_id', $channel->id)
                ->whereNotNull('dedupe_key')
                ->pluck('dedupe_key')
                ->flip()
                ->all();

            $groups = [];
            $duplicateRows = (int) ($preview['duplicate_rows'] ?? 0);
            foreach ($preview['groups'] as $group) {
                $isDuplicate = $group['external_order_id'] !== null
                    ? isset($existingOrders[$group['external_order_id']])
                    : isset($existingKeys[$group['dedupe_key']]);

                if ($isDuplicate) {
                    $duplicateRows += (int) $group['row_count'];
                } else {
                    $groups[] = $group;
                }
            }

            $required = [];
            foreach ($groups as $group) {
                foreach ($group['items'] as $item) {
                    $productId = $item['product_id'];
                    $required[$productId] = ($required[$productId] ?? 0) + (int) $item['quantity'];
                }
            }

            $products = Product::where('store_id', $store->id)
                ->where('is_active', true)
                ->whereIn('id', array_keys($required))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($required as $productId => $quantity) {
                $product = $products->get((string) $productId);
                if (! $product || $product->stock < $quantity) {
                    $name = $products->get((string) $productId)?->name ?? 'Produk';
                    throw ValidationException::withMessages([
                        'preview_token' => "Stok {$name} tidak cukup. Perbarui stok lalu ulangi pratinjau.",
                    ]);
                }
            }

            $successRows = 0;
            $totalRows = 0;
            $failedRows = count($preview['invalid_rows']);

            $import = $store->imports()->create([
                'channel_id' => $channel->id,
                'file_name' => $preview['file_name'],
                'total_rows' => $preview['total_rows'],
                'success_rows' => 0,
                'duplicate_rows' => 0,
                'failed_rows' => $failedRows,
            ]);

            foreach ($groups as $group) {
                $total = 0;
                $items = [];
                foreach ($group['items'] as $item) {
                    $subtotal = (int) $item['quantity'] * (int) $item['unit_price'];
                    $total += $subtotal;
                    $items[] = [
                        'product_id' => $item['product_id'],
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => (int) $item['unit_price'],
                        'subtotal' => $subtotal,
                    ];
                }

                $transaction = $store->transactions()->create([
                    'channel_id' => $channel->id,
                    'import_id' => $import->id,
                    'transaction_date' => $group['date'],
                    'external_order_id' => $group['external_order_id'],
                    'dedupe_key' => $group['external_order_id'] === null ? $group['dedupe_key'] : null,
                    'total_amount' => $total,
                    'note' => $group['note'],
                ]);
                $transaction->items()->createMany($items);

                $successRows += (int) $group['row_count'];
                $totalRows += (int) $group['row_count'];
            }

            foreach ($required as $productId => $quantity) {
                $products->get((string) $productId)->decrement('stock', $quantity);
            }

            $totalRows += $duplicateRows + $failedRows;
            $import->update([
                'total_rows' => $totalRows,
                'success_rows' => $successRows,
                'duplicate_rows' => $duplicateRows,
                'failed_rows' => $failedRows,
            ]);

            return [
                'file_name' => $import->file_name,
                'channel_name' => $channel->name,
                'total_rows' => $totalRows,
                'success_rows' => $successRows,
                'duplicate_rows' => $duplicateRows,
                'failed_rows' => $failedRows,
            ];
        });

        Cache::forget($key);
        $request->session()->forget('import_preview_token');

        return redirect()->route('imports.index')->with('importResult', $result);
    }

    public function cancel(Request $request, StoreContext $context): RedirectResponse
    {
        $store = $context->store();
        $token = $request->session()->get('import_preview_token');
        if (is_string($token) && preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            Cache::forget($this->cacheKey($store->id, $token));
        }
        $request->session()->forget('import_preview_token');

        return redirect()->route('imports.index')->with('status', 'Pratinjau impor dibatalkan.');
    }

    public function template()
    {
        $csv = implode("\n", [
            implode(',', self::COLUMNS),
            now()->toDateString().',Contoh Produk,1,50000,,Contoh baris (hapus sebelum impor)',
        ])."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-impor-niagaku.csv"',
        ]);
    }

    /**
     * @return array{total:int, valid:int, duplicate:int, invalid:array<int, array{row:int, reason:string}>, groups:array<int, array<string, mixed>>}
     */
    private function parseCsv(UploadedFile $file, Store $store, Channel $channel): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca.']);
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '');
            $columns = is_array($header) ? array_map(
                fn ($value) => Str::lower(trim((string) $value)),
                $header,
            ) : [];
            if (isset($columns[0])) {
                $columns[0] = preg_replace('/^\xEF\xBB\xBF/', '', $columns[0]);
            }

            $required = array_slice(self::COLUMNS, 0, 4);
            $hasDuplicates = count($columns) !== count(array_unique($columns));
            $hasUnknown = array_diff($columns, self::COLUMNS) !== [];
            $hasMissing = array_diff($required, $columns) !== [];

            if ($hasDuplicates || $hasUnknown || $hasMissing) {
                throw ValidationException::withMessages([
                    'file' => 'Format kolom tidak dikenali. Gunakan template standar NiagaKu dengan kolom: '
                        .implode(', ', self::COLUMNS).'.',
                ]);
            }

            $indexes = array_flip($columns);
            $products = Product::where('store_id', $store->id)->where('is_active', true)->get();
            $productByName = [];
            $ambiguous = [];
            foreach ($products as $product) {
                $name = Str::lower(trim($product->name));
                if (isset($productByName[$name])) {
                    $ambiguous[$name] = true;
                } else {
                    $productByName[$name] = $product;
                }
            }
            $remaining = $products->pluck('stock', 'id')->map(fn ($stock) => (int) $stock)->all();

            $existingOrders = Transaction::where('store_id', $store->id)
                ->where('channel_id', $channel->id)
                ->whereNotNull('external_order_id')
                ->pluck('external_order_id')
                ->flip()
                ->all();
            $existingKeys = Transaction::where('store_id', $store->id)
                ->where('channel_id', $channel->id)
                ->whereNotNull('dedupe_key')
                ->pluck('dedupe_key')
                ->flip()
                ->all();

            $seenKeys = [];
            $groups = [];
            $invalid = [];
            $total = 0;
            $valid = 0;
            $duplicate = 0;
            $line = 1;

            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if ($row === [null] || implode('', array_map(fn ($value) => trim((string) $value), $row)) === '') {
                    continue;
                }
                $total++;

                if (count($row) !== count($columns)) {
                    $invalid[] = ['row' => $line, 'reason' => 'Jumlah kolom tidak sesuai.'];

                    continue;
                }

                $cell = fn (string $name) => trim((string) ($row[$indexes[$name]] ?? ''));
                $date = $cell('tanggal');
                $productName = $cell('nama_produk');
                $quantityRaw = $cell('jumlah');
                $priceRaw = $cell('harga_satuan');
                $orderId = isset($indexes['id_pesanan']) ? $cell('id_pesanan') : '';
                $note = isset($indexes['keterangan']) ? $cell('keterangan') : '';

                $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                    $invalid[] = ['row' => $line, 'reason' => 'Tanggal tidak valid. Gunakan format YYYY-MM-DD.'];

                    continue;
                }

                if (! ctype_digit($quantityRaw) || (int) $quantityRaw < 1
                    || ! ctype_digit($priceRaw) || (int) $priceRaw < 0) {
                    $invalid[] = ['row' => $line, 'reason' => 'Jumlah atau harga tidak valid.'];

                    continue;
                }

                $nameKey = Str::lower($productName);
                if (isset($ambiguous[$nameKey])) {
                    $invalid[] = ['row' => $line, 'reason' => 'Nama produk ambigu di toko ini.'];

                    continue;
                }
                $product = $productByName[$nameKey] ?? null;
                if (! $product) {
                    $invalid[] = ['row' => $line, 'reason' => 'Produk tidak ditemukan atau tidak aktif.'];

                    continue;
                }

                $quantity = (int) $quantityRaw;
                $price = (int) $priceRaw;
                $dedupeKey = $orderId === ''
                    ? hash('sha256', implode('|', [$channel->id, $parsedDate->format('Y-m-d'), $product->id, $quantity, $price]))
                    : null;

                $isDuplicate = $orderId !== ''
                    ? isset($existingOrders[$orderId])
                    : isset($existingKeys[$dedupeKey]) || isset($seenKeys[$dedupeKey]);
                if ($isDuplicate) {
                    $duplicate++;

                    continue;
                }

                $available = $remaining[$product->id] ?? 0;
                if ($available < $quantity) {
                    $invalid[] = ['row' => $line, 'reason' => "Stok tidak cukup. Tersedia {$available}."];

                    continue;
                }
                $remaining[$product->id] = $available - $quantity;

                if ($orderId !== '') {
                    $groupKey = 'order:'.$orderId;
                } else {
                    $seenKeys[$dedupeKey] = true;
                    $groupKey = 'key:'.$dedupeKey;
                }

                if (! isset($groups[$groupKey])) {
                    $groups[$groupKey] = [
                        'external_order_id' => $orderId !== '' ? $orderId : null,
                        'date' => $parsedDate->format('Y-m-d'),
                        'note' => $note !== '' ? $note : null,
                        'dedupe_key' => $dedupeKey,
                        'row_count' => 0,
                        'items' => [],
                    ];
                } elseif ($groups[$groupKey]['note'] === null && $note !== '') {
                    $groups[$groupKey]['note'] = $note;
                }

                $groups[$groupKey]['row_count']++;
                $groups[$groupKey]['items'][] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                ];
                $valid++;
            }
        } finally {
            fclose($handle);
        }

        return [
            'total' => $total,
            'valid' => $valid,
            'duplicate' => $duplicate,
            'invalid' => $invalid,
            'groups' => array_values($groups),
        ];
    }

    private function cacheKey(string $storeId, string $token): string
    {
        return "import-preview:{$storeId}:{$token}";
    }
}
