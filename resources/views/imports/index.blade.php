@extends('layouts.app')

@section('title', 'Impor CSV - NiagaKu')
@section('heading', 'Impor CSV')

@section('actions')
    <a
        href="{{ route('imports.template') }}"
        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
    >
        Unduh Template
    </a>
@endsection

@section('content')
    <div class="space-y-6">
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Impor belum dapat diproses.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('importResult'))
            @php($result = session('importResult'))
            <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 sm:p-5" aria-labelledby="import-result-title">
                <h2 id="import-result-title" class="font-semibold">Impor Selesai</h2>
                <p class="mt-1 text-sm">
                    {{ $result['file_name'] }} ke {{ $result['channel_name'] }}.
                </p>
                <dl class="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-emerald-700">Total</dt>
                        <dd class="font-semibold tabular-nums">{{ $result['total_rows'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-emerald-700">Berhasil</dt>
                        <dd class="font-semibold tabular-nums">{{ $result['success_rows'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-emerald-700">Duplikat</dt>
                        <dd class="font-semibold tabular-nums">{{ $result['duplicate_rows'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-emerald-700">Gagal</dt>
                        <dd class="font-semibold tabular-nums">{{ $result['failed_rows'] }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="upload-title">
            <h2 id="upload-title" class="font-semibold text-slate-900">Unggah File</h2>
            <p class="mt-1 text-sm text-slate-600">
                Gunakan template standar NiagaKu. Kolom wajib: tanggal, nama_produk, jumlah, harga_satuan.
                Kolom opsional: id_pesanan, keterangan.
            </p>

            <form method="POST" action="{{ route('imports.preview') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 md:grid-cols-2">
                @csrf

                <div>
                    <label for="channel_id" class="mb-1 block text-xs font-medium text-slate-600">Kanal</label>
                    <select
                        id="channel_id"
                        name="channel_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 transition focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    >
                        <option value="">Pilih kanal</option>
                        @foreach ($channels as $channel)
                            <option value="{{ $channel->id }}" @selected(old('channel_id', $preview['channel_id'] ?? null) === $channel->id)>{{ $channel->name }}</option>
                        @endforeach
                    </select>
                    @if ($channels->isEmpty())
                        <p class="mt-1 text-xs text-amber-700">Belum ada kanal aktif. Aktifkan kanal terlebih dahulu.</p>
                    @endif
                </div>

                <div>
                    <label for="file" class="mb-1 block text-xs font-medium text-slate-600">File CSV</label>
                    <input
                        id="file"
                        name="file"
                        type="file"
                        accept=".csv,text/csv"
                        required
                        class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-emerald-700 hover:file:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                    >
                    <p class="mt-1 text-xs text-slate-500">Maksimal 2 MB, UTF-8, pemisah koma.</p>
                </div>

                <div class="md:col-span-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                    >
                        Pratinjau
                    </button>
                </div>
            </form>
        </section>

        @if ($preview)
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="preview-title">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 id="preview-title" class="font-semibold text-slate-900">Pratinjau Impor</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $preview['file_name'] }} ke {{ $preview['channel_name'] }}</p>
                        <p class="mt-2 text-sm text-slate-700">
                            {{ $preview['valid_rows'] }} baris valid,
                            {{ $preview['duplicate_rows'] }} baris duplikat,
                            {{ $preview['failed_rows'] }} baris bermasalah.
                        </p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">Belum tersimpan</span>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 p-3">
                        <dt class="text-slate-500">Total baris</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-slate-900">{{ $preview['total_rows'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                        <dt class="text-emerald-700">Valid</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-emerald-800">{{ $preview['valid_rows'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-3">
                        <dt class="text-sky-700">Duplikat</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-sky-800">{{ $preview['duplicate_rows'] }}</dd>
                    </div>
                    <div class="rounded-xl border border-red-200 bg-red-50 p-3">
                        <dt class="text-red-700">Bermasalah</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-red-800">{{ $preview['failed_rows'] }}</dd>
                    </div>
                </dl>

                @if ($preview['invalid_rows'] !== [])
                    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-2 font-medium">Baris</th>
                                    <th scope="col" class="px-4 py-2 font-medium">Alasan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($preview['invalid_rows'] as $invalid)
                                    <tr>
                                        <td class="px-4 py-2 tabular-nums text-slate-600">{{ $invalid['row'] }}</td>
                                        <td class="px-4 py-2 text-red-700">{{ $invalid['reason'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($preview['duplicate_rows'] > 0)
                    <p class="mt-3 text-sm text-slate-600">Baris duplikat akan dilewati agar transaksi tidak tercatat dua kali.</p>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    <form method="POST" action="{{ route('imports.store') }}">
                        @csrf
                        <input type="hidden" name="preview_token" value="{{ session('import_preview_token') }}">
                        <button
                            type="submit"
                            class="rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                        >
                            Konfirmasi Impor
                        </button>
                    </form>
                    <form method="POST" action="{{ route('imports.cancel') }}">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                        >
                            Batalkan
                        </button>
                    </form>
                </div>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="history-title">
            <h2 id="history-title" class="font-semibold text-slate-900">Riwayat Impor</h2>

            @if ($imports->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
                    Belum ada riwayat impor.
                </p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-2 font-medium">Waktu</th>
                                <th scope="col" class="px-4 py-2 font-medium">Kanal</th>
                                <th scope="col" class="px-4 py-2 font-medium">File</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Total</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Berhasil</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Duplikat</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Gagal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($imports as $import)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-2 text-slate-600">{{ \App\Support\Format::date($import->created_at) }}</td>
                                    <td class="px-4 py-2 text-slate-700">{{ $import->channel?->name ?? '-' }}</td>
                                    <td class="max-w-xs truncate px-4 py-2 text-slate-700">{{ $import->file_name }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums text-slate-700">{{ $import->total_rows }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums text-emerald-700">{{ $import->success_rows }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums text-sky-700">{{ $import->duplicate_rows }}</td>
                                    <td class="px-4 py-2 text-right tabular-nums text-red-700">{{ $import->failed_rows }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $imports->links() }}</div>
            @endif
        </section>
    </div>
@endsection
