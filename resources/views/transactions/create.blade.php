@extends('layouts.app')

@section('title', 'Catat Transaksi — NiagaKu')
@section('heading', 'Catat Transaksi')

@section('actions')
    <a
        href="{{ route('transactions.index') }}"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Kembali
    </a>
@endsection

@section('content')
    @if ($products->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center">
            <p class="text-sm font-medium text-slate-700">Belum ada produk aktif</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Tambahkan produk terlebih dahulu sebelum mencatat transaksi penjualan.</p>
            <a href="{{ route('products.create') }}" class="mt-4 inline-block rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                Tambah Produk
            </a>
        </section>
    @else
        @include('transactions._form')
    @endif
@endsection
