<form
    method="POST"
    action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
    class="space-y-5"
>
    @csrf
    @if ($product->exists)
        @method('PUT')
    @endif

    <div>
        <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama Produk</label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $product->name) }}"
            maxlength="150"
            required
            autofocus
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
        >
        @error('name')
            <p id="name-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="category" class="mb-1.5 block text-sm font-medium text-slate-700">Kategori <span class="font-normal text-slate-400">(opsional)</span></label>
        <input
            id="category"
            name="category"
            type="text"
            value="{{ old('category', $product->category) }}"
            maxlength="80"
            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
            @error('category') aria-invalid="true" aria-describedby="category-error" @enderror
        >
        @error('category')
            <p id="category-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="price" class="mb-1.5 block text-sm font-medium text-slate-700">Harga</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-500">Rp</span>
            <input
                id="price"
                name="price"
                type="number"
                min="0"
                step="1"
                value="{{ old('price', $product->price) }}"
                required
                class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                @error('price') aria-invalid="true" aria-describedby="price-error" @enderror
            >
        </div>
        @error('price')
            <p id="price-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="stock" class="mb-1.5 block text-sm font-medium text-slate-700">Stok</label>
            <input
                id="stock"
                name="stock"
                type="number"
                min="0"
                step="1"
                value="{{ old('stock', $product->stock) }}"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                @error('stock') aria-invalid="true" aria-describedby="stock-error" @enderror
            >
            @error('stock')
                <p id="stock-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="min_stock" class="mb-1.5 block text-sm font-medium text-slate-700">Batas Minimum Stok</label>
            <input
                id="min_stock"
                name="min_stock"
                type="number"
                min="0"
                step="1"
                value="{{ old('min_stock', $product->min_stock ?? 5) }}"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                @error('min_stock') aria-invalid="true" aria-describedby="min-stock-error" @enderror
            >
            @error('min_stock')
                <p id="min-stock-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/60 px-4 py-3">
        <input type="hidden" name="is_active" value="0">
        <label for="is_active" class="flex items-center gap-2.5 text-sm font-medium text-slate-700">
            <input
                id="is_active"
                name="is_active"
                type="checkbox"
                value="1"
                @checked(old('is_active', $product->exists ? $product->is_active : true))
                class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-600"
            >
            Tampil di katalog
        </label>
    </div>

    <div class="flex flex-wrap items-center gap-3 pt-1">
        <button
            type="submit"
            class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
        >
            Simpan
        </button>
        <a
            href="{{ route('products.index') }}"
            class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
        >
            Batal
        </a>
    </div>
</form>
