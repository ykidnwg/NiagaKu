@extends('layouts.app')

@section('title', 'Transaksi — NiagaKu')
@section('heading', 'Transaksi')

@section('actions')
    <a
        href="{{ route('transactions.create') }}"
        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Catat Transaksi
    </a>
    <a
        href="{{ route('imports.index') }}"
        class="hidden items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 sm:inline-flex"
    >
        Impor CSV
    </a>
@endsection

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form
            method="GET"
            action="{{ route('transactions.index') }}"
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_11rem_11rem_auto] lg:items-end"
        >
            <div>
                <label for="search" class="mb-1 block text-xs font-medium text-slate-600">Cari</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari produk atau keterangan..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
            </div>

            <div>
                <label for="period" class="mb-1 block text-xs font-medium text-slate-600">Periode</label>
                <select
                    id="period"
                    name="period"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                    <option value="all" @selected($period === 'all')>Semua periode</option>
                    <option value="today" @selected($period === 'today')>Hari ini</option>
                    <option value="week" @selected($period === 'week')>Minggu ini</option>
                    <option value="month" @selected($period === 'month')>Bulan ini</option>
                </select>
            </div>

            <div>
                <label for="channel_id" class="mb-1 block text-xs font-medium text-slate-600">Kanal</label>
                <select
                    id="channel_id"
                    name="channel_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                >
                    <option value="">Semua kanal</option>
                    @foreach ($channels as $channel)
                        <option value="{{ $channel->id }}" @selected($channelId === $channel->id)>{{ $channel->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                >
                    Terapkan
                </button>
                @if ($hasFilter)
                    <a
                        href="{{ route('transactions.index') }}"
                        class="rounded-lg px-2.5 py-2 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                    >
                        Reset filter
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($transactions->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center">
            @if ($hasFilter)
                <p class="text-sm font-medium text-slate-700">Tidak ada transaksi yang cocok</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Coba kata kunci lain atau ubah filter periode dan kanal.</p>
                <a href="{{ route('transactions.index') }}" class="mt-4 inline-block rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    Reset filter
                </a>
            @else
                <p class="text-sm font-medium text-slate-700">Belum ada transaksi</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Catat transaksi penjualan pertama agar stok dan ringkasan penjualan mulai tercatat.</p>
                <a href="{{ route('transactions.create') }}" class="mt-4 inline-block rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                    Catat Transaksi
                </a>
            @endif
        </section>
    @else
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Tanggal</th>
                        <th scope="col" class="px-4 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kanal</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Jumlah</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total</th>
                        <th scope="col" class="px-4 py-3 font-medium">Sumber</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($transactions as $transaction)
                        @php
                            $productNames = $transaction->items->map(fn ($item) => $item->product?->name ?? 'Produk tidak tersedia')->implode(', ');
                            $totalQuantity = $transaction->items->sum('quantity');
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ \App\Support\Format::date($transaction->transaction_date) }}</td>
                            <td class="px-4 py-3">
                                <div class="max-w-xs font-medium text-slate-900">{{ $productNames }}</div>
                                @if ($transaction->note)
                                    <div class="mt-0.5 max-w-xs truncate text-xs text-slate-500">{{ $transaction->note }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @include('transactions._channel', ['channel' => $transaction->channel])
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $totalQuantity }} unit</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($transaction->total_amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $transaction->import_id ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $transaction->import_id ? 'Impor' : 'Manual' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a
                                        href="{{ route('transactions.edit', $transaction) }}"
                                        class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                                    >
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Hapus transaksi ini? Stok produk akan dikembalikan.')">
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
            @foreach ($transactions as $transaction)
                @php
                    $productNames = $transaction->items->map(fn ($item) => $item->product?->name ?? 'Produk tidak tersedia')->implode(', ');
                    $totalQuantity = $transaction->items->sum('quantity');
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs text-slate-500">{{ \App\Support\Format::date($transaction->transaction_date) }}</p>
                            <h2 class="mt-0.5 font-semibold text-slate-900">{{ $productNames }}</h2>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $transaction->import_id ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $transaction->import_id ? 'Impor' : 'Manual' }}
                        </span>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Kanal</dt>
                            <dd class="mt-0.5">@include('transactions._channel', ['channel' => $transaction->channel])</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Jumlah</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-slate-800">{{ $totalQuantity }} unit</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-slate-500">Total</dt>
                            <dd class="font-semibold tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($transaction->total_amount) }}</dd>
                        </div>
                    </dl>

                    @if ($transaction->note)
                        <p class="mt-2 text-sm text-slate-600">{{ $transaction->note }}</p>
                    @endif

                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('transactions.edit', $transaction) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                            Ubah
                        </a>
                        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Hapus transaksi ini? Stok produk akan dikembalikan.')">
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

        <section class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm sm:px-5">
            <p class="text-sm text-slate-500">{{ $transactions->total() }} transaksi</p>
            <p class="text-sm text-slate-600">
                Total Pendapatan
                <span class="ml-2 text-base font-semibold tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($totalAmount) }}</span>
            </p>
        </section>

        <div>
            {{ $transactions->links() }}
        </div>
    @endif
@endsection
