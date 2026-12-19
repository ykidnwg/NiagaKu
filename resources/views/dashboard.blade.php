@extends('layouts.app')

@section('title', 'Dashboard — NiagaKu')
@section('heading', 'Dashboard')

@section('actions')
    <a
        href="{{ route('transactions.create') }}"
        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Catat Transaksi
    </a>
    <a
        href="{{ route('products.index') }}"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Kelola Produk
    </a>
@endsection

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-emerald-700">Toko aktif</p>
        <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $store->name }}</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
            Selamat datang di NiagaKu. Ringkasan penjualan, produk, dan transaksi akan tampil di halaman ini
            setelah data toko dicatat.
        </p>
    </section>

    <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-8 text-center">
        <p class="text-sm font-medium text-slate-700">Belum ada ringkasan penjualan</p>
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
            Catat transaksi penjualan untuk mulai mengisi ringkasan penjualan toko.
        </p>
    </section>
@endsection
