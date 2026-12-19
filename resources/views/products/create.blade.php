@extends('layouts.app')

@section('title', 'Tambah Produk — NiagaKu')
@section('heading', 'Tambah Produk')

@section('actions')
    <a href="{{ route('products.index') }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]">
        Kembali
    </a>
@endsection

@section('content')
    <div class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        @include('products._form', ['product' => $product])
    </div>
@endsection
