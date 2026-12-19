@extends('layouts.app')

@section('title', 'Produk — NiagaKu')
@section('heading', 'Produk')

@section('actions')
    <a
        href="{{ route('products.create') }}"
        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Tambah Produk
    </a>
@endsection

@section('content')
    @php
        $filterBase = array_filter(['search' => $search !== '' ? $search : null]);
    @endphp

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <form method="GET" action="{{ route('products.index') }}" class="flex w-full gap-2 lg:max-w-md">
                @if ($lowStock)
                    <input type="hidden" name="lowStock" value="1">
                @endif
                <div class="min-w-0 flex-1">
                    <label for="search" class="sr-only">Cari produk</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Cari nama produk..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                </div>
                <button
                    type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                >
                    Cari
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-2" aria-label="Filter produk">
                <a
                    href="{{ route('products.index', $filterBase) }}"
                    @if (! $lowStock) aria-current="page" @endif
                    class="rounded-full px-3 py-1.5 text-sm transition {{ ! $lowStock ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Semua
                </a>
                <a
                    href="{{ route('products.index', $filterBase + ['lowStock' => 1]) }}"
                    @if ($lowStock) aria-current="page" @endif
                    class="rounded-full px-3 py-1.5 text-sm transition {{ $lowStock ? 'bg-amber-50 font-semibold text-amber-800' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Stok Menipis
                    <span class="ml-1 rounded-full bg-white/70 px-1.5 py-0.5 text-xs font-semibold text-slate-600">{{ $lowStockCount }}</span>
                </a>
            </div>
        </div>
    </section>

    @if ($products->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center">
            @if ($search !== '' || $lowStock)
                <p class="text-sm font-medium text-slate-700">Tidak ada produk yang cocok</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Coba kata kunci lain atau tampilkan semua produk.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-block rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    Reset filter
                </a>
            @else
                <p class="text-sm font-medium text-slate-700">Belum ada produk</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Tambahkan produk pertama agar bisa dipakai saat mencatat transaksi.</p>
                <a href="{{ route('products.create') }}" class="mt-4 inline-block rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                    Tambah Produk
                </a>
            @endif
        </section>
    @else
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Harga</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Stok</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($products as $product)
                        <tr class="transition-colors hover:bg-slate-50/80">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $product->name }}</div>
                                @unless ($product->is_active)
                                    <span class="mt-1 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Nonaktif</span>
                                @endunless
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category ?: '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">
                                {{ $product->stock }}
                                <div class="text-xs text-slate-400">min. {{ $product->min_stock }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @include('products._status', ['product' => $product])
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                        href="{{ route('products.edit', $product) }}"
                                        class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                    >
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini? Riwayat transaksi produk tetap tersimpan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid gap-3 md:hidden">
            @foreach ($products as $product)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate font-semibold text-slate-900">{{ $product->name }}</h2>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $product->category ?: 'Tanpa kategori' }}</p>
                        </div>
                        @include('products._status', ['product' => $product])
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Harga</dt>
                            <dd class="font-medium tabular-nums text-slate-800">Rp {{ number_format($product->price, 0, ',', '.') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Stok</dt>
                            <dd class="font-medium tabular-nums text-slate-800">{{ $product->stock }} <span class="text-xs font-normal text-slate-400">(min. {{ $product->min_stock }})</span></dd>
                        </div>
                    </dl>

                    @unless ($product->is_active)
                        <p class="mt-2 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Nonaktif</p>
                    @endunless

                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('products.edit', $product) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                            Ubah
                        </a>
                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini? Riwayat transaksi produk tetap tersimpan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $products->links() }}
        </div>
    @endif
@endsection
