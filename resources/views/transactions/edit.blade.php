@extends('layouts.app')

@section('title', 'Ubah Transaksi — NiagaKu')
@section('heading', 'Ubah Transaksi')

@section('actions')
    <a
        href="{{ route('transactions.index') }}"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Kembali
    </a>
@endsection

@section('content')
    @include('transactions._form')
@endsection
