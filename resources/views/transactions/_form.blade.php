@php
    $editing = $transaction !== null;
    $rows = array_values(old('items', $items));
    $selectedDate = old('transaction_date', $transaction?->transaction_date?->toDateString() ?? now()->toDateString());
    $selectedChannel = (string) old('channel_id', $transaction?->channel_id ?? '');
    $initialTotal = collect($rows)->sum(fn ($row) => (int) ($row['quantity'] ?? 0) * (int) ($row['unit_price'] ?? 0));
@endphp

<form
    id="transaction-form"
    method="POST"
    action="{{ $editing ? route('transactions.update', $transaction) : route('transactions.store') }}"
    class="space-y-5"
>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Periksa kembali data transaksi yang diisi.
        </div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="transaction_date" class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Transaksi</label>
                <input
                    id="transaction_date"
                    name="transaction_date"
                    type="date"
                    value="{{ $selectedDate }}"
                    max="{{ now()->toDateString() }}"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    @error('transaction_date') aria-invalid="true" aria-describedby="transaction-date-error" @enderror
                >
                @error('transaction_date')
                    <p id="transaction-date-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <fieldset @error('channel_id') aria-describedby="channel-error" @enderror>
                <legend class="mb-1.5 block text-sm font-medium text-slate-700">Kanal Penjualan</legend>
                <div class="flex flex-wrap gap-2">
                    @forelse ($channels as $channel)
                        <label class="cursor-pointer">
                            <input
                                type="radio"
                                name="channel_id"
                                value="{{ $channel->id }}"
                                class="peer sr-only"
                                @checked($selectedChannel === (string) $channel->id)
                                required
                            >
                            <span class="inline-flex rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600 peer-focus-visible:ring-offset-2">
                                {{ $channel->name }}
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada kanal penjualan untuk toko ini.</p>
                    @endforelse
                </div>
                @error('channel_id')
                    <p id="channel-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <h2 class="text-base font-semibold text-slate-900">Item Transaksi</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih produk, jumlah, dan harga satuan. Stok produk akan berkurang setelah transaksi disimpan.</p>

        <div class="mt-4 space-y-3">
            @foreach ($rows as $i => $row)
                @php
                    $selectedProduct = (string) ($row['product_id'] ?? '');
                    $productKey = "items.{$i}.product_id";
                    $quantityKey = "items.{$i}.quantity";
                    $priceKey = "items.{$i}.unit_price";
                @endphp
                <div data-item-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Item {{ $i + 1 }}</p>
                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-6">
                            <label for="item-product-{{ $i }}" class="mb-1.5 block text-sm font-medium text-slate-700">Produk</label>
                            <select
                                id="item-product-{{ $i }}"
                                name="items[{{ $i }}][product_id]"
                                data-item-product
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                                @error($productKey) aria-invalid="true" aria-describedby="item-product-{{ $i }}-error" @enderror
                            >
                                <option value="" @selected($selectedProduct === '')>Pilih produk</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" data-price="{{ $product->price }}" @selected($selectedProduct === (string) $product->id)>
                                        {{ $product->name }}@if ($product->trashed()) (diarsipkan)@endif — Rp{{ number_format($product->price, 0, ',', '.') }} · stok {{ $product->stock }}
                                    </option>
                                @endforeach
                            </select>
                            @error($productKey)
                                <p id="item-product-{{ $i }}-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="item-quantity-{{ $i }}" class="mb-1.5 block text-sm font-medium text-slate-700">Jumlah</label>
                            <input
                                id="item-quantity-{{ $i }}"
                                name="items[{{ $i }}][quantity]"
                                type="number"
                                min="1"
                                step="1"
                                inputmode="numeric"
                                data-item-quantity
                                value="{{ $row['quantity'] ?? 1 }}"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                                @error($quantityKey) aria-invalid="true" aria-describedby="item-quantity-{{ $i }}-error" @enderror
                            >
                            @error($quantityKey)
                                <p id="item-quantity-{{ $i }}-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-4">
                            <label for="item-unit-price-{{ $i }}" class="mb-1.5 block text-sm font-medium text-slate-700">Harga Satuan</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-500">Rp</span>
                                <input
                                    id="item-unit-price-{{ $i }}"
                                    name="items[{{ $i }}][unit_price]"
                                    type="number"
                                    min="0"
                                    step="1"
                                    inputmode="numeric"
                                    data-item-price
                                    value="{{ $row['unit_price'] ?? '' }}"
                                    required
                                    class="w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                                    @error($priceKey) aria-invalid="true" aria-describedby="item-unit-price-{{ $i }}-error" @enderror
                                >
                            </div>
                            @error($priceKey)
                                <p id="item-unit-price-{{ $i }}-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_16rem] md:items-start">
            <div>
                <label for="note" class="mb-1.5 block text-sm font-medium text-slate-700">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea
                    id="note"
                    name="note"
                    rows="3"
                    maxlength="255"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    @error('note') aria-invalid="true" aria-describedby="note-error" @enderror
                >{{ old('note', $transaction?->note) }}</textarea>
                @error('note')
                    <p id="note-error" role="alert" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                <p class="text-sm font-medium text-emerald-800">Total Transaksi</p>
                <output id="transaction-total" class="mt-1 block text-2xl font-semibold tabular-nums tracking-tight text-slate-900">{{ \App\Support\Format::rupiah($initialTotal) }}</output>
                <p class="mt-2 text-xs leading-5 text-slate-500">Dihitung otomatis dari jumlah dikali harga satuan setiap item.</p>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-3 pt-1">
        @if ($editing)
            <button
                type="submit"
                name="save_action"
                value="save"
                class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
            >
                Simpan Perubahan
            </button>
        @else
            <button
                type="submit"
                name="save_action"
                value="save"
                class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
            >
                Simpan Transaksi
            </button>
            <button
                type="submit"
                name="save_action"
                value="again"
                class="rounded-lg border border-emerald-600 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
            >
                Simpan &amp; Catat Lagi
            </button>
        @endif
        <a
            href="{{ route('transactions.index') }}"
            class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
        >
            Batal
        </a>
    </div>
</form>
