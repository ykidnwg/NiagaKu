<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NiagaKu — Dashboard Penjualan Multi-Kanal</title>
    <meta name="description" content="Catat produk dan transaksi dari berbagai kanal penjualan, lalu pantau pendapatan, tren, produk terlaris, dan stok dalam satu dashboard.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="landing-page antialiased">
    <a class="landing-skip" href="#konten">Lewati ke konten utama</a>

    <header class="landing-header">
        <div class="landing-container landing-header__inner">
            <a class="landing-wordmark" href="{{ url('/') }}">NiagaKu</a>

            <nav class="landing-nav" aria-label="Navigasi utama">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara kerja</a>
                <a href="#tanya-jawab">Tanya jawab</a>
            </nav>

            <a class="landing-button landing-button--header" href="{{ route('login') }}">Masuk</a>
        </div>
    </header>

    <main id="konten" tabindex="-1">
        <section class="landing-hero-section" aria-labelledby="hero-title">
            <div class="landing-container landing-hero">
                <div class="landing-hero__copy">
                    <p class="landing-eyebrow landing-enter">Dashboard penjualan multi-kanal</p>

                    <h1 id="hero-title" class="landing-hero__title landing-enter">
                        <span aria-hidden="true">Jualan di banyak kanal. Angkanya tetap <span class="landing-highlight">satu cerita<svg class="landing-highlight__line" viewBox="0 0 160 12" preserveAspectRatio="none"><path d="M3 8.5C38 4.5 88 3 157 6.5" pathLength="1" /></svg></span>.</span>
                        <span class="landing-sr-only">Jualan di banyak kanal. Angkanya tetap satu cerita.</span>
                    </h1>

                    <p class="landing-lead landing-enter">Catat produk dan transaksi dari kanal yang Anda jual, lalu lihat pendapatan, tren, dan produk terlaris dalam satu dashboard.</p>

                    <div class="landing-actions landing-enter">
                        <a class="landing-button landing-button--primary" href="{{ route('login') }}">Masuk</a>
                        <a class="landing-button landing-button--outline" href="{{ route('catalog.index') }}">Lihat katalog</a>
                        <a class="landing-text-link" href="#cara-kerja">Lihat cara kerja</a>
                    </div>
                </div>

                <figure class="landing-preview landing-enter">
                    <figcaption class="landing-preview__caption">Pratinjau dashboard dengan data contoh</figcaption>

                    <div class="landing-preview__panel" aria-hidden="true">
                        <div class="landing-preview__topbar">
                            <span class="landing-preview__app">Dashboard NiagaKu</span>
                            <div class="landing-preview__filters">
                                <span class="landing-chip landing-chip--active">Bulan Ini</span>
                                <span class="landing-chip">Semua Kanal</span>
                            </div>
                        </div>

                        <div class="landing-preview__metrics">
                            <div class="landing-metric">
                                <span class="landing-metric__label">Pendapatan</span>
                                <strong class="landing-metric__value">Rp24.850.000</strong>
                            </div>
                            <div class="landing-metric">
                                <span class="landing-metric__label">Transaksi</span>
                                <strong class="landing-metric__value landing-metric__value--small">186 transaksi</strong>
                            </div>
                            <div class="landing-metric">
                                <span class="landing-metric__label">Produk terjual</span>
                                <strong class="landing-metric__value landing-metric__value--small">312 produk terjual</strong>
                            </div>
                        </div>

                        <div class="landing-chart-wrap">
                            <svg class="landing-chart" viewBox="0 0 500 180" role="presentation" focusable="false">
                                <g class="landing-chart__grid">
                                    <line x1="12" y1="40" x2="488" y2="40" />
                                    <line x1="12" y1="85" x2="488" y2="85" />
                                    <line x1="12" y1="130" x2="488" y2="130" />
                                </g>
                                <path class="landing-chart__area" d="M20 140 C58 136 65 112 95 112 C130 112 140 124 170 122 C205 120 215 82 245 78 C278 74 290 90 320 90 C355 90 365 50 395 45 C430 40 445 30 480 25 L480 166 L20 166 Z" />
                                <path class="landing-chart-line" d="M20 140 C58 136 65 112 95 112 C130 112 140 124 170 122 C205 120 215 82 245 78 C278 74 290 90 320 90 C355 90 365 50 395 45 C430 40 445 30 480 25" pathLength="1" stroke-dasharray="1" />
                                <g class="landing-chart__points">
                                    <circle cx="20" cy="140" r="4" />
                                    <circle cx="95" cy="112" r="4" />
                                    <circle cx="170" cy="122" r="4" />
                                    <circle cx="245" cy="78" r="4" />
                                    <circle cx="320" cy="90" r="4" />
                                    <circle cx="395" cy="45" r="4" />
                                    <circle cx="480" cy="25" r="4" />
                                </g>
                            </svg>
                        </div>

                        <div class="landing-float landing-float-products">
                            <p class="landing-float__title">Produk terlaris</p>
                            <ol class="landing-rank">
                                <li><span class="landing-rank__no">1</span><span class="landing-rank__name">Kaos Polos Katun</span><span class="landing-rank__qty">72</span></li>
                                <li><span class="landing-rank__no">2</span><span class="landing-rank__name">Celana Chino</span><span class="landing-rank__qty">48</span></li>
                                <li><span class="landing-rank__no">3</span><span class="landing-rank__name">Hijab Voal</span><span class="landing-rank__qty">37</span></li>
                            </ol>
                        </div>

                        <div class="landing-float landing-float-stock landing-float--late">
                            <span class="landing-float-stock__dot"></span>
                            <span>
                                <strong>Stok menipis</strong>
                                <small>3 produk perlu diisi ulang</small>
                            </span>
                        </div>
                    </div>
                </figure>
            </div>
        </section>

        <section class="landing-channels" aria-label="Kanal penjualan yang dapat dicatat">
            <div class="landing-container landing-channels__inner">
                <span class="landing-channels__label">Kanal yang bisa Anda catat</span>
                <ul class="landing-channels__list">
                    <li>Shopee</li>
                    <li>Tokopedia</li>
                    <li>TikTok Shop</li>
                    <li>WhatsApp</li>
                </ul>
                <span class="landing-channels__note">Pilih kanal saat mencatat transaksi.</span>
            </div>
        </section>

        <section id="fitur" class="landing-section" aria-labelledby="fitur-title">
            <div class="landing-container">
                <div class="landing-section__head landing-reveal">
                    <h2 id="fitur-title">Yang penting terlihat, dalam satu pandangan.</h2>
                    <p>Dari ringkasan sampai stok menipis, semua yang rutin dicek sudah ada di tempatnya.</p>
                </div>

                <div class="landing-bento">
                    <article class="landing-card landing-card--wide landing-reveal">
                        <div class="landing-card__visual landing-filter-visual" aria-hidden="true">
                            <div class="landing-filter-visual__chips">
                                <span>Hari Ini</span>
                                <span>Minggu Ini</span>
                                <span class="is-active">Bulan Ini</span>
                            </div>
                            <div class="landing-filter-visual__row">
                                <span class="landing-filter-visual__select">Semua Kanal</span>
                                <span class="landing-filter-visual__amount">Rp24.850.000</span>
                            </div>
                            <div class="landing-filter-visual__bars">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                        </div>
                        <h3>Ringkasan yang bisa disaring</h3>
                        <p>Pilih periode Hari Ini, Minggu Ini, atau Bulan Ini, lalu saring berdasarkan kanal untuk melihat performa tiap sumber penjualan.</p>
                    </article>

                    <article class="landing-card landing-reveal">
                        <div class="landing-card__visual landing-spark-visual" aria-hidden="true">
                            <svg viewBox="0 0 260 110" preserveAspectRatio="none" focusable="false">
                                <g>
                                    <line x1="8" y1="30" x2="252" y2="30" />
                                    <line x1="8" y1="65" x2="252" y2="65" />
                                    <line x1="8" y1="100" x2="252" y2="100" />
                                </g>
                                <path d="M8 88 C38 82 45 64 74 68 C104 72 112 42 142 48 C170 54 182 26 210 34 C228 38 238 18 252 12" />
                            </svg>
                            <span class="landing-spark-visual__tag">Tren naik</span>
                        </div>
                        <h3>Tren penjualan</h3>
                        <p>Grafik garis mengikuti periode dan kanal terpilih, jadi naik-turun penjualan mudah dibaca.</p>
                    </article>

                    <article class="landing-card landing-reveal">
                        <div class="landing-card__visual landing-ranking-visual" aria-hidden="true">
                            <div class="landing-ranking-visual__row">
                                <span class="landing-ranking-visual__name">Kaos Polos Katun</span>
                                <span class="landing-ranking-visual__bar"><span style="width: 92%"></span></span>
                            </div>
                            <div class="landing-ranking-visual__row">
                                <span class="landing-ranking-visual__name">Celana Chino</span>
                                <span class="landing-ranking-visual__bar"><span style="width: 68%"></span></span>
                            </div>
                            <div class="landing-ranking-visual__row">
                                <span class="landing-ranking-visual__name">Hijab Voal</span>
                                <span class="landing-ranking-visual__bar"><span style="width: 46%"></span></span>
                            </div>
                        </div>
                        <h3>Produk terlaris</h3>
                        <p>Lima produk dengan jumlah terjual terbanyak pada periode dan kanal yang sama.</p>
                    </article>

                    <article class="landing-card landing-reveal">
                        <div class="landing-card__visual landing-stock-visual" aria-hidden="true">
                            <div class="landing-stock-visual__row">
                                <span>Kaos Polos Katun</span>
                                <span class="landing-status landing-status--safe">Aman</span>
                            </div>
                            <div class="landing-stock-visual__row">
                                <span>Celana Chino</span>
                                <span class="landing-status landing-status--low">Menipis</span>
                            </div>
                            <div class="landing-stock-visual__row">
                                <span>Tas Kanvas</span>
                                <span class="landing-status landing-status--empty">Habis</span>
                            </div>
                        </div>
                        <h3>Stok dalam pantauan</h3>
                        <p>Tandai produk berstatus Aman, Menipis, atau Habis, dan ketahui produk yang perlu segera diisi ulang.</p>
                    </article>

                    <article class="landing-card landing-reveal">
                        <div class="landing-card__visual landing-order-visual" aria-hidden="true">
                            <div class="landing-order-visual__row">
                                <span>2 × Kaos Polos Katun</span>
                                <span>Rp150.000</span>
                            </div>
                            <div class="landing-order-visual__row">
                                <span>1 × Celana Chino</span>
                                <span>Rp185.000</span>
                            </div>
                            <div class="landing-order-visual__total">
                                <span>Total transaksi</span>
                                <strong>Rp335.000</strong>
                            </div>
                        </div>
                        <h3>Transaksi multi-produk</h3>
                        <p>Catat beberapa produk dalam satu transaksi. Setelah disimpan, stok produk berkurang sesuai jumlah yang terjual.</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="cara-kerja" class="landing-section landing-steps-section" aria-labelledby="cara-kerja-title">
            <div class="landing-container">
                <div class="landing-section__head landing-reveal">
                    <h2 id="cara-kerja-title">Cara kerja</h2>
                </div>

                <ol class="landing-steps">
                    <li class="landing-step landing-reveal">
                        <span class="landing-step__number">01</span>
                        <h3>Siapkan produk</h3>
                        <p>Isi nama produk, harga, stok awal, dan batas stok minimum.</p>
                    </li>
                    <li class="landing-step landing-reveal">
                        <span class="landing-step__number">02</span>
                        <h3>Catat transaksi</h3>
                        <p>Pilih tanggal, kanal, produk, jumlah, dan harga satuan. Stok mengikuti transaksi yang disimpan.</p>
                    </li>
                    <li class="landing-step landing-reveal">
                        <span class="landing-step__number">03</span>
                        <h3>Pantau dashboard</h3>
                        <p>Ganti periode atau kanal untuk membaca pendapatan, tren, produk terlaris, dan stok menipis.</p>
                    </li>
                </ol>
            </div>
        </section>

        <section id="tanya-jawab" class="landing-section landing-faq-section" aria-labelledby="tanya-jawab-title">
            <div class="landing-container landing-faq-layout">
                <div class="landing-section__head landing-reveal">
                    <h2 id="tanya-jawab-title">Tanya jawab</h2>
                </div>

                <div class="landing-faq">
                    <details class="landing-reveal" open>
                        <summary>Apakah NiagaKu terhubung otomatis ke Shopee, Tokopedia, TikTok Shop, atau WhatsApp?</summary>
                        <p>Belum. NiagaKu belum melakukan sinkronisasi otomatis dengan marketplace. Produk dan transaksi dicatat manual di dalam aplikasi.</p>
                    </details>
                    <details class="landing-reveal">
                        <summary>Kanal apa saja yang tersedia?</summary>
                        <p>Kanal yang tersedia antara lain Shopee, Tokopedia, TikTok Shop, dan WhatsApp. Pilih kanal setiap kali mencatat transaksi agar ringkasan bisa disaring.</p>
                    </details>
                    <details class="landing-reveal">
                        <summary>Apa yang terjadi pada stok setelah transaksi disimpan?</summary>
                        <p>Stok produk berkurang sesuai jumlah yang terjual. Produk dengan stok nol ditandai Habis, sedangkan yang mencapai batas minimum ditandai Menipis.</p>
                    </details>
                </div>
            </div>
        </section>

        <section class="landing-cta" aria-labelledby="cta-title">
            <div class="landing-container landing-cta__inner">
                <div class="landing-cta__copy landing-reveal">
                    <h2 id="cta-title">Mulai dari transaksi hari ini.</h2>
                    <p>Masuk ke dashboard, catat penjualan, dan lihat toko Anda lebih jelas.</p>
                </div>
                <a class="landing-button landing-button--cream landing-reveal" href="{{ route('login') }}">Masuk</a>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container landing-footer__inner">
            <div class="landing-footer__brand">
                <a class="landing-wordmark landing-wordmark--light" href="{{ url('/') }}">NiagaKu</a>
                <p>Dashboard penjualan untuk penjual multi-kanal.</p>
            </div>
            <div class="landing-footer__meta">
                <a href="{{ route('login') }}">Masuk</a>
                <p>&copy; {{ date('Y') }} NiagaKu</p>
            </div>
        </div>
    </footer>
</body>
</html>
