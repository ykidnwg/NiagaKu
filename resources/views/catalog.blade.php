<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Produk{{ $store ? ' — '.$store->name : '' }} — NiagaKu</title>
    <meta name="description" content="Lihat produk yang tersedia dan pesan langsung melalui WhatsApp.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="catalog-page antialiased">
    <a class="catalog-skip" href="#katalog">Lewati ke katalog</a>

    <header class="catalog-header">
        <div class="catalog-container catalog-header__inner">
            <a class="catalog-wordmark" href="{{ url('/') }}">NiagaKu</a>
            @if ($store)
                <span class="catalog-store-name">{{ $store->name }}</span>
            @endif
        </div>
    </header>

    <main id="katalog" class="catalog-main" tabindex="-1">
        <div class="catalog-container">
            <section class="catalog-intro" aria-labelledby="catalog-title">
                <p class="catalog-eyebrow">Katalog {{ $store?->name ?? 'NiagaKu' }}</p>
                <h1 id="catalog-title" class="catalog-title">Pilih produk, pesan lewat WhatsApp.</h1>
                <p class="catalog-lead">Centang produk yang ingin dipesan, lalu kirim daftarnya ke penjual. Total di bawah adalah perkiraan sebelum dikonfirmasi.</p>
            </section>

            @if ($errors->any())
                <div class="catalog-alert" role="alert">
                    <strong>Pesanan belum bisa diproses.</strong>
                    <p>{{ $errors->first('products') }}</p>
                </div>
            @endif

            @if (! $store)
                <div class="catalog-empty">
                    <p>Katalog belum tersedia.</p>
                </div>
            @elseif ($products->isEmpty())
                <div class="catalog-empty">
                    <p>Belum ada produk yang tersedia.</p>
                </div>
            @else
                <form id="catalog-form" method="GET" action="{{ route('catalog.whatsapp') }}">
                    <div class="catalog-grid">
                        @foreach ($products as $product)
                            @php($available = $product->stock > 0)
                            <label class="catalog-card {{ $available ? '' : 'catalog-card--soldout' }}" style="--i: {{ $loop->index }}">
                                <input class="catalog-check" type="checkbox" name="products[]" value="{{ $product->id }}" @disabled(! $available) data-price="{{ $product->price }}">
                                <span class="catalog-card__body">
                                    <span class="catalog-card__top">
                                        <span class="catalog-category">{{ $product->category }}</span>
                                        <span class="catalog-badge {{ $available ? 'catalog-badge--available' : 'catalog-badge--soldout' }}">
                                            {{ $available ? 'Tersedia' : 'Habis' }}
                                        </span>
                                    </span>
                                    <strong class="catalog-card__name">{{ $product->name }}</strong>
                                    <span class="catalog-card__price">{{ \App\Support\Format::rupiah($product->price) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="catalog-bar">
                        <div class="catalog-bar__summary">
                            <span id="catalog-count" class="catalog-bar__count">0 produk dipilih</span>
                            <span id="catalog-total" class="catalog-bar__total">Total perkiraan Rp0</span>
                        </div>
                        <button id="catalog-submit" class="catalog-submit" type="submit">Pesan via WhatsApp</button>
                    </div>
                </form>
            @endif
        </div>
    </main>

    <footer class="catalog-footer">
        <div class="catalog-container catalog-footer__inner">
            <span>NiagaKu</span>
            <span>Pesan dikonfirmasi langsung oleh penjual melalui WhatsApp.</span>
        </div>
    </footer>
</body>
</html>
