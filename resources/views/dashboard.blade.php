@extends('layouts.app')

@section('title', 'Dashboard - NiagaKu')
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
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Ringkasan penjualan</p>
                <p class="mt-1 text-sm text-slate-600">{{ $store->name }} &middot; {{ $periodLabel }}</p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="inline-flex w-fit rounded-full bg-slate-100 p-1" role="group" aria-label="Filter periode">
                    @foreach (['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini'] as $key => $label)
                        <a
                            href="{{ route('dashboard', array_filter(['period' => $key, 'channel_id' => $channelId !== '' ? $channelId : null])) }}"
                            @if ($period === $key) aria-current="page" @endif
                            class="rounded-full px-3 py-1.5 text-sm transition {{ $period === $key ? 'bg-white font-semibold text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('dashboard') }}" class="flex gap-2">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <div>
                        <label for="channel_id" class="sr-only">Kanal penjualan</label>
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
                    <button
                        type="submit"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                    >
                        Terapkan
                    </button>
                </form>
            </div>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penjualan">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pendapatan</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($summary['revenue']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $periodLabel }}</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Transaksi</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">{{ number_format($summary['transactions'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Transaksi tercatat</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Produk Terjual</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">{{ number_format($summary['products_sold'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Total unit terjual</p>
        </article>

        <a
            href="{{ route('products.index', ['lowStock' => 1]) }}"
            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-amber-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2"
        >
            <p class="text-sm font-medium text-slate-500">Stok Menipis</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums text-slate-900">{{ number_format($lowStockCount, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs font-medium text-amber-700 group-hover:text-amber-800">Lihat produk &rarr;</p>
        </a>
    </section>

    @if (! $hasAnyTransactions)
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center">
            <p class="text-sm font-medium text-slate-700">Belum ada transaksi</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Catat transaksi penjualan pertama agar ringkasan dan tren penjualan mulai muncul di sini.</p>
            <a href="{{ route('transactions.create') }}" class="mt-4 inline-block rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700">
                Catat Transaksi
            </a>
        </section>
    @elseif (! $hasFilteredTransactions)
        <section class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center">
            <p class="text-sm font-medium text-slate-700">Tidak ada transaksi pada periode ini</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Coba pilih periode atau kanal lain untuk melihat ringkasan penjualan.</p>
            <a href="{{ route('dashboard') }}" class="mt-4 inline-block rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                Reset filter
            </a>
        </section>
    @else
        @php
            $chartWidth = 720;
            $chartHeight = 240;
            $padLeft = 88;
            $padRight = 20;
            $padTop = 20;
            $padBottom = 34;
            $plotWidth = $chartWidth - $padLeft - $padRight;
            $plotHeight = $chartHeight - $padTop - $padBottom;
            $maxRevenue = max(1, max(array_column($trend, 'revenue')));
            $count = count($trend);
            $points = [];
            foreach ($trend as $index => $point) {
                $x = $count === 1 ? $padLeft + $plotWidth / 2 : $padLeft + ($index / ($count - 1)) * $plotWidth;
                $y = $chartHeight - $padBottom - ($point['revenue'] / $maxRevenue) * $plotHeight;
                $points[] = [
                    'x' => round($x, 1),
                    'y' => round($y, 1),
                    'label' => $point['label'],
                    'revenue' => $point['revenue'],
                ];
            }
            $linePath = '';
            foreach ($points as $index => $point) {
                $linePath .= ($index === 0 ? 'M' : ' L').$point['x'].' '.$point['y'];
            }
            $first = $points[0];
            $last = $points[$count - 1];
            $areaPath = 'M '.$first['x'].' '.($chartHeight - $padBottom);
            foreach ($points as $point) {
                $areaPath .= ' L '.$point['x'].' '.$point['y'];
            }
            $areaPath .= ' L '.$last['x'].' '.($chartHeight - $padBottom).' Z';
            $labelIndexes = array_unique([0, intdiv($count - 1, 2), $count - 1]);
            $axisRupiah = static function (int $value): string {
                $format = static fn (float $amount): string => rtrim(rtrim(number_format($amount, 1, ',', ''), '0'), ',');

                return match (true) {
                    $value >= 1_000_000_000 => 'Rp'.$format($value / 1_000_000_000).'M',
                    $value >= 1_000_000 => 'Rp'.$format($value / 1_000_000).'jt',
                    $value >= 1_000 => 'Rp'.number_format($value / 1_000, 0, ',', '').'rb',
                    default => 'Rp'.$value,
                };
            };
        @endphp

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Tren Penjualan</h2>
                        <p class="mt-1 text-sm text-slate-500">Pendapatan harian {{ strtolower($periodLabel) }}</p>
                    </div>
                    <p class="text-sm font-semibold tabular-nums text-emerald-700">{{ \App\Support\Format::rupiah($summary['revenue']) }}</p>
                </div>

                <figure class="mt-4">
                    <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="w-full" role="img" aria-labelledby="trend-title trend-desc">
                        <title id="trend-title">Tren penjualan {{ $periodLabel }}</title>
                        <desc id="trend-desc">Grafik garis pendapatan harian dari {{ $trend[0]['label'] }} sampai {{ $trend[$count - 1]['label'] }}.</desc>

                        <defs>
                            <linearGradient id="trend-area" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.25" />
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0" />
                            </linearGradient>
                        </defs>

                        @foreach ([1, 0.5, 0] as $ratio)
                            @php $gridY = $chartHeight - $padBottom - ($ratio * $plotHeight); @endphp
                            <line x1="{{ $padLeft }}" y1="{{ $gridY }}" x2="{{ $chartWidth - $padRight }}" y2="{{ $gridY }}" stroke="#e2e8f0" stroke-dasharray="3 5" />
                            <text x="{{ $padLeft - 10 }}" y="{{ $gridY }}" text-anchor="end" dominant-baseline="middle" fill="#94a3b8" class="text-[20px] sm:text-[12px]">{{ $axisRupiah((int) round($maxRevenue * $ratio)) }}</text>
                        @endforeach

                        <path d="{{ $areaPath }}" fill="url(#trend-area)" />
                        <path d="{{ $linePath }}" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

                        @foreach ($points as $point)
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="8" fill="transparent" pointer-events="all">
                                <title>{{ $point['label'] }}: {{ \App\Support\Format::rupiah($point['revenue']) }}</title>
                            </circle>
                            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="2.5" fill="#ffffff" stroke="#059669" stroke-width="2" pointer-events="none" />
                        @endforeach

                        @foreach ($labelIndexes as $index)
                            @php
                                $point = $points[$index];
                                $anchor = $count === 1 ? 'middle' : ($index === 0 ? 'start' : ($index === $count - 1 ? 'end' : 'middle'));
                            @endphp
                            <text x="{{ $point['x'] }}" y="{{ $chartHeight - 8 }}" text-anchor="{{ $anchor }}" fill="#64748b" class="text-[20px] sm:text-[12px]">{{ $point['label'] }}</text>
                        @endforeach
                    </svg>
                </figure>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Produk Terlaris</h2>
                        <p class="mt-1 text-sm text-slate-500">Berdasarkan unit terjual</p>
                    </div>
                </div>

                @if (empty($topProducts))
                    <p class="mt-6 text-sm text-slate-500">Belum ada produk terjual pada periode ini.</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach ($topProducts as $index => $product)
                            <li class="flex items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-semibold text-emerald-700">{{ $index + 1 }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $product['name'] }}</p>
                                    <p class="text-xs text-slate-500">{{ number_format($product['quantity'], 0, ',', '.') }} unit terjual</p>
                                </div>
                                <p class="shrink-0 text-sm font-semibold tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($product['revenue']) }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Transaksi Terbaru</h2>
                    <p class="mt-1 text-sm text-slate-500">Lima transaksi terakhir pada filter ini</p>
                </div>
                <a
                    href="{{ route('transactions.index', array_filter(['period' => $period, 'channel_id' => $channelId !== '' ? $channelId : null])) }}"
                    class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600"
                >
                    Lihat semua
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <p class="px-5 py-6 text-sm text-slate-500">Belum ada transaksi pada periode ini.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentTransactions as $transaction)
                        <li class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">
                                    {{ $transaction->items->pluck('product.name')->filter()->join(', ') ?: 'Transaksi' }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ \App\Support\Format::date($transaction->transaction_date) }}
                                    &middot; {{ $transaction->channel?->name ?? 'Tanpa kanal' }}
                                </p>
                            </div>
                            <p class="shrink-0 text-sm font-semibold tabular-nums text-slate-900">{{ \App\Support\Format::rupiah($transaction->total_amount) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection
