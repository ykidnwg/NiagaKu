<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request, StoreContext $context): View
    {
        $store = $context->store();
        $search = trim((string) $request->query('search', ''));
        $period = (string) $request->query('period', 'all');
        if (! in_array($period, ['today', 'week', 'month'], true)) {
            $period = 'all';
        }

        $channels = $store->channels()->orderBy('name')->get();
        $channelId = (string) $request->query('channel_id', '');
        if ($channelId !== '' && ! $channels->contains('id', $channelId)) {
            $channelId = '';
        }

        $today = now();

        $query = $store->transactions()
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('note', 'like', "%{$search}%")
                        ->orWhereHas('items.product', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($period === 'today', fn (Builder $query) => $query->whereDate('transaction_date', $today->toDateString()))
            ->when($period === 'week', fn (Builder $query) => $query
                ->whereDate('transaction_date', '>=', $today->copy()->startOfWeek()->toDateString())
                ->whereDate('transaction_date', '<=', $today->copy()->endOfWeek()->toDateString()))
            ->when($period === 'month', fn (Builder $query) => $query
                ->whereDate('transaction_date', '>=', $today->copy()->startOfMonth()->toDateString())
                ->whereDate('transaction_date', '<=', $today->copy()->endOfMonth()->toDateString()))
            ->when($channelId !== '', fn (Builder $query) => $query->where('channel_id', $channelId));

        $totalAmount = (int) (clone $query)->sum('total_amount');

        $transactions = $query
            ->with(['channel', 'items.product'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('transactions.index', [
            'store' => $store,
            'transactions' => $transactions,
            'channels' => $channels,
            'search' => $search,
            'period' => $period,
            'channelId' => $channelId,
            'totalAmount' => $totalAmount,
            'hasFilter' => $search !== '' || $period !== 'all' || $channelId !== '',
        ]);
    }

    public function create(StoreContext $context): View
    {
        $store = $context->store();

        return view('transactions.create', [
            'store' => $store,
            'transaction' => null,
            'items' => [['product_id' => '', 'quantity' => 1, 'unit_price' => '']],
            'products' => $this->productOptions($store),
            'channels' => $store->channels()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, StoreContext $context): RedirectResponse
    {
        $store = $context->store();
        $data = $request->validate($this->rules($store));

        DB::transaction(function () use ($store, $data) {
            $items = collect($data['items'])->values();
            $required = $items->groupBy('product_id')->map(fn ($lines) => (int) $lines->sum('quantity'));

            $products = Product::withTrashed()
                ->where('store_id', $store->id)
                ->whereIn('id', $required->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($required as $productId => $quantity) {
                $product = $products->get((string) $productId);
                if (! $product || $product->stock < $quantity) {
                    $index = $items->search(fn ($item) => $item['product_id'] === $productId);
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'Stok tidak cukup. Sisa stok: '.($product?->stock ?? 0).'.',
                    ]);
                }
            }

            $total = 0;
            $normalized = [];
            foreach ($items as $item) {
                $subtotal = (int) $item['quantity'] * (int) $item['unit_price'];
                $total += $subtotal;
                $normalized[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (int) $item['unit_price'],
                    'subtotal' => $subtotal,
                ];
            }

            $transaction = $store->transactions()->create([
                'channel_id' => $data['channel_id'],
                'transaction_date' => $data['transaction_date'],
                'note' => $data['note'] ?? null,
                'total_amount' => $total,
            ]);

            $transaction->items()->createMany($normalized);

            foreach ($required as $productId => $quantity) {
                $products->get((string) $productId)->decrement('stock', $quantity);
            }
        });

        if (($data['save_action'] ?? 'save') === 'again') {
            return redirect()->route('transactions.create')
                ->with('status', 'Transaksi berhasil disimpan. Silakan catat transaksi berikutnya.');
        }

        return redirect()->route('transactions.index')->with('status', 'Transaksi berhasil disimpan.');
    }

    public function edit(StoreContext $context, string $transaction): View
    {
        $store = $context->store();
        $transaction = $this->findTransaction($store, $transaction);
        $transaction->load('items');

        return view('transactions.edit', [
            'store' => $store,
            'transaction' => $transaction,
            'items' => $transaction->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all(),
            'products' => $this->productOptions($store, $transaction),
            'channels' => $store->channels()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, StoreContext $context, string $transaction): RedirectResponse
    {
        $store = $context->store();
        $transaction = $this->findTransaction($store, $transaction);
        $data = $request->validate($this->rules($store, $transaction));

        DB::transaction(function () use ($store, $transaction, $data) {
            $transaction = $store->transactions()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $oldQuantities = $transaction->items()
                ->get()
                ->groupBy('product_id')
                ->map(fn ($lines) => (int) $lines->sum('quantity'));

            $items = collect($data['items'])->values();
            $newQuantities = $items->groupBy('product_id')->map(fn ($lines) => (int) $lines->sum('quantity'));

            $productIds = $oldQuantities->keys()->merge($newQuantities->keys())->unique()->values()->all();
            $products = Product::withTrashed()
                ->where('store_id', $store->id)
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($newQuantities as $productId => $quantity) {
                $product = $products->get((string) $productId);
                $available = $product ? $product->stock + (int) ($oldQuantities->get($productId) ?? 0) : 0;
                if ($available < $quantity) {
                    $index = $items->search(fn ($item) => $item['product_id'] === $productId);
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'Stok tidak cukup. Sisa stok: '.$available.'.',
                    ]);
                }
            }

            $total = 0;
            $normalized = [];
            foreach ($items as $item) {
                $subtotal = (int) $item['quantity'] * (int) $item['unit_price'];
                $total += $subtotal;
                $normalized[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => (int) $item['unit_price'],
                    'subtotal' => $subtotal,
                ];
            }

            $transaction->update([
                'channel_id' => $data['channel_id'],
                'transaction_date' => $data['transaction_date'],
                'note' => $data['note'] ?? null,
                'total_amount' => $total,
            ]);

            $transaction->items()->delete();
            $transaction->items()->createMany($normalized);

            foreach ($oldQuantities as $productId => $quantity) {
                $products->get((string) $productId)?->increment('stock', $quantity);
            }
            foreach ($newQuantities as $productId => $quantity) {
                $products->get((string) $productId)?->decrement('stock', $quantity);
            }
        });

        return redirect()->route('transactions.index')->with('status', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(StoreContext $context, string $transaction): RedirectResponse
    {
        $store = $context->store();
        $transaction = $this->findTransaction($store, $transaction);

        DB::transaction(function () use ($store, $transaction) {
            $transaction = $store->transactions()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $quantities = $transaction->items()
                ->get()
                ->groupBy('product_id')
                ->map(fn ($lines) => (int) $lines->sum('quantity'));

            $products = Product::withTrashed()
                ->where('store_id', $store->id)
                ->whereIn('id', $quantities->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $transaction->items()->delete();
            $transaction->delete();

            foreach ($quantities as $productId => $quantity) {
                $products->get((string) $productId)?->increment('stock', $quantity);
            }
        });

        return redirect()->route('transactions.index')
            ->with('status', 'Transaksi dihapus. Stok produk telah dikembalikan.');
    }

    private function findTransaction(Store $store, string $id): Transaction
    {
        return $store->transactions()->findOrFail($id);
    }

    /**
     * @return Collection<int, Product>
     */
    private function productOptions(Store $store, ?Transaction $transaction = null): Collection
    {
        $referenced = $transaction ? $transaction->items()->pluck('product_id')->all() : [];

        return Product::withTrashed()
            ->where('store_id', $store->id)
            ->where(function (Builder $query) use ($referenced) {
                $query->where(fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at'));
                if ($referenced !== []) {
                    $query->orWhereIn('id', $referenced);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function rules(Store $store, ?Transaction $transaction = null): array
    {
        $productExists = Rule::exists('products', 'id')->where(function ($query) use ($store, $transaction) {
            $query->where('store_id', $store->id);
            if ($transaction === null) {
                $query->where('is_active', true)->whereNull('deleted_at');
            }
        });

        return [
            'channel_id' => ['required', Rule::exists('channels', 'id')->where('store_id', $store->id)],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', $productExists],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'save_action' => ['nullable', Rule::in(['save', 'again'])],
        ];
    }
}
