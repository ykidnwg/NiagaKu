<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $store = $this->publicStore();

        $products = $store?->products()
            ->where('is_active', true)
            ->orderBy('name')
            ->get() ?? collect();

        return view('catalog', [
            'store' => $store,
            'products' => $products,
        ]);
    }

    public function whatsapp(Request $request): RedirectResponse
    {
        $store = $this->publicStore();

        if (! $store) {
            return redirect()->route('catalog.index')
                ->withErrors(['products' => 'Katalog belum tersedia.']);
        }

        $ids = collect($request->input('products', []))
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return redirect()->route('catalog.index')
                ->withErrors(['products' => 'Pilih minimal satu produk terlebih dahulu.']);
        }

        $products = $store->products()
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();

        if ($products->count() !== $ids->count()) {
            return redirect()->route('catalog.index')
                ->withErrors(['products' => 'Ada produk yang sudah tidak tersedia. Silakan pilih ulang.']);
        }

        $number = $this->normalizeWhatsapp($store->whatsapp_number);

        if ($number === '') {
            return redirect()->route('catalog.index')
                ->withErrors(['products' => 'Penjual belum menambahkan nomor WhatsApp.']);
        }

        $lines = $products
            ->map(fn (Product $product) => "- {$product->name} — ".Format::rupiah($product->price))
            ->implode("\n");

        $message = "Halo {$store->name}, saya mau memesan:\n\n{$lines}\n\nTotal perkiraan: ".Format::rupiah($products->sum('price'));

        return redirect()->away('https://wa.me/'.$number.'?text='.rawurlencode($message));
    }

    private function publicStore(): ?Store
    {
        // shortcut: single active store for MVP; replace with per-store catalog when multi-store launches
        return Store::query()->oldest('created_at')->oldest('id')->first();
    }

    private function normalizeWhatsapp(?string $number): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }
}
