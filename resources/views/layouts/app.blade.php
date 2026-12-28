<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NiagaKu')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @php
        $current = match (true) {
            request()->routeIs('dashboard') => 'dashboard',
            request()->routeIs('products.*') => 'products',
            request()->routeIs('transactions.*') => 'transactions',
            request()->routeIs('imports.*') => 'imports',
            default => '',
        };
    @endphp

    <div class="min-h-screen lg:flex">
        <aside class="border-b border-slate-200 bg-white lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:border-b-0 lg:border-r">
            <div class="flex h-full flex-col p-4 lg:p-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 px-2 py-1 text-lg font-bold tracking-tight text-emerald-700">
                    NiagaKu
                </a>

                <nav aria-label="Navigasi utama" class="mt-6 flex flex-wrap gap-1 lg:flex-col">
                    <a
                        href="{{ route('dashboard') }}"
                        @if ($current === 'dashboard') aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm transition {{ $current === 'dashboard' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        Dashboard
                    </a>
                    <a
                        href="{{ route('products.index') }}"
                        @if ($current === 'products') aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm transition {{ $current === 'products' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        Produk
                    </a>
                    <a
                        href="{{ route('transactions.index') }}"
                        @if ($current === 'transactions') aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm transition {{ $current === 'transactions' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        Transaksi
                    </a>
                    <a
                        href="{{ route('imports.index') }}"
                        @if ($current === 'imports') aria-current="page" @endif
                        class="rounded-lg px-3 py-2 text-sm transition {{ $current === 'imports' ? 'bg-emerald-50 font-semibold text-emerald-800' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        Impor
                    </a>
                </nav>

                <div class="mt-6 border-t border-slate-200 pt-4 lg:mt-auto">
                    <p class="px-2 text-xs text-slate-500">Masuk sebagai</p>
                    <p class="truncate px-2 text-sm font-medium text-slate-700">{{ auth()->user()->name }}</p>
                    <p class="truncate px-2 text-xs text-slate-500">{{ $store->name }}</p>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3 px-2">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 active:scale-[0.98]"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
                    <div class="min-w-0">
                        <h1 class="text-xl font-semibold tracking-tight text-slate-900">@yield('heading', 'Dashboard')</h1>
                        <p class="truncate text-sm text-slate-500">@yield('subheading', $store->name)</p>
                    </div>

                    @hasSection('actions')
                        <div class="flex items-center gap-2">@yield('actions')</div>
                    @endif
                </div>
            </header>

            <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
