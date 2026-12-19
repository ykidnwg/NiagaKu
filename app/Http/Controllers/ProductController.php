<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\StoreContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, StoreContext $context): View
    {
        $store = $context->store();
        $search = trim((string) $request->query('search', ''));
        $lowStock = $request->boolean('lowStock');

        $products = $store->products()
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->when($lowStock, fn (Builder $query) => $query->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', [
            'store' => $store,
            'products' => $products,
            'search' => $search,
            'lowStock' => $lowStock,
            'lowStockCount' => $store->products()->whereColumn('stock', '<=', 'min_stock')->count(),
        ]);
    }

    public function create(StoreContext $context): View
    {
        return view('products.create', [
            'store' => $context->store(),
            'product' => new Product,
        ]);
    }

    public function store(Request $request, StoreContext $context): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $data['is_active'] ??= true;

        $context->store()->products()->create($data);

        return redirect()->route('products.index')->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(StoreContext $context, string $product): View
    {
        return view('products.edit', [
            'store' => $context->store(),
            'product' => $this->findProduct($context, $product),
        ]);
    }

    public function update(Request $request, StoreContext $context, string $product): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $this->findProduct($context, $product)->update($data);

        return redirect()->route('products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(StoreContext $context, string $product): RedirectResponse
    {
        $this->findProduct($context, $product)->delete();

        return redirect()->route('products.index')->with('status', 'Produk dihapus. Riwayat transaksinya tetap tersimpan.');
    }

    private function findProduct(StoreContext $context, string $id): Product
    {
        return $context->store()->products()->findOrFail($id);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
