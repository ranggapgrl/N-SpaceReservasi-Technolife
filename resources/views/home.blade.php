@extends('layouts.app')

@section('title', 'Needs Study Space | Premium Workspace')

@section('content')

@php
    // Data area statis untuk Open Space
    $areas = collect([
        [
            'type'        => 'Main Open Space',
            'capacity'    => 20,
            'description' => 'Area utama yang luas, nyaman, dan dirancang khusus untuk fokus bekerja secara individu maupun kolaborasi santai.',
            'image'       => asset('images/background.jpg'),
            'facilities'  => ['WiFi Cepat', 'Colokan Listrik', 'Kursi Ergonomis', 'AC'],
        ],
        [
            'type'        => 'Quiet Zone',
            'capacity'    => 8,
            'description' => 'Zona khusus bagi Anda yang membutuhkan ketenangan ekstra tanpa gangguan suara bising untuk membaca atau skripsian.',
            'image'       => asset('images/background.jpg'),
            'facilities'  => ['WiFi Cepat', 'Colokan Listrik', 'Suasana Tenang', 'AC'],
        ],
        [
            'type'        => 'Discussion Corner',
            'capacity'    => 6,
            'description' => 'Sudut interaktif yang ideal untuk berdiskusi kelompok kecil, meeting santai, atau kerja kelompok.',
            'image'       => asset('images/background.jpg'),
            'facilities'  => ['WiFi Cepat', 'Meja Luas', 'Colokan Listrik', 'AC'],
        ],
    ]);

    $tarifs = [
        ['key' => 'mahasiswa', 'name' => 'Mahasiswa', 'price' => '35.000'],
        ['key' => 'umum',      'name' => 'Umum',      'price' => '55.000'],
    ];

    // Pusat konfigurasi alamat, tautan Google Maps, dan kontak WhatsApp admin
    $address = 'Jl. Ir. Soekarno No.4, RW.6, Cibeusi, Kec. Jatinangor, Kabupaten Sumedang, Jawa Barat 45363';
    $mapsSearchUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode('Needs Study Space ' . $address);
    $mapsEmbedUrl = 'https://maps.google.com/maps?q=' . urlencode($address) . '&t=&z=16&ie=UTF8&iwloc=&output=embed';
    $adminPhoneDisplay = '0877-8313-0584';
    $adminWhatsappUrl = 'https://wa.me/6287783130584?text=' . urlencode('Halo Admin Needs Study Space, saya ingin bertanya seputar reservasi.');
@endphp

@include('partials.nss-style')

<style>
    /* ---- khusus halaman home ---- */
    .nss-sec { padding: 4rem 0; overflow: hidden; }
    .nss-sec--white { background: #fff; }
    .nss-sec--paper { background: var(--nss-paper); }
    @media (min-width: 768px) { .nss-sec { padding: 6rem 0; } }
    .nss-sec-head { max-width: 36rem; }
    .nss-sec-head p, .nss-split-head p { margin-top: .75rem; color: var(--nss-muted); }
    .nss-split-head p { max-width: 20rem; }

    .nss-split { display: grid; gap: 2.5rem; }
    @media (min-width: 1024px) { .nss-split { grid-template-columns: minmax(0, 4fr) minmax(0, 8fr); gap: 3.5rem; } }

    /* hero */
    .nss-hero { padding: 2.5rem 0 4rem; overflow: hidden; }
    .nss-hero-grid { display: grid; gap: 2rem; align-items: center; }
    .nss-hero-text p { margin-top: 1.25rem; max-width: 24rem; color: var(--nss-muted); }
    .nss-hero-text p.price { margin-top: 1rem; color: var(--nss-ink); }
    .nss-hero-cta { display: flex; flex-direction: column; align-items: stretch; gap: 1.25rem; margin-top: 2rem; }
    .nss-hero-cta .nss-link { align-self: flex-start; }

    .nss-hero-img { aspect-ratio: 4 / 3; overflow: hidden; border-radius: 10px; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .05); }
    .nss-hero-img img { width: 100%; height: 100%; object-fit: cover; }

    @media (min-width: 640px) {
        .nss-hero-cta { flex-direction: row; align-items: center; }
        .nss-hero-cta .nss-link { align-self: auto; }
    }
    @media (min-width: 768px) {
        .nss-hero { padding: 4rem 0 6rem; }
        .nss-hero-grid { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 3rem; }
        .nss-hero-img { aspect-ratio: 5 / 4; }
    }
    @media (min-width: 1024px) {
        .nss-hero { padding: 6rem 0 8rem; }
        .nss-hero-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 5rem; }
        .nss-hero-text p { max-width: 100%; font-size: 1.1rem; }
    }

    /* area */
    .nss-areas-grid { display: grid; gap: 2rem; margin-top: 2.5rem; }
    .nss-areas-info { min-width: 0; }
    .nss-areas-info .nss-stack { margin-top: 1.5rem; }
    .nss-areas-info .desc { margin-top: .5rem; line-height: 1.65; color: #4b5a66; }
    .nss-areas-info h3.fac { margin-top: 1.5rem; font-size: .875rem; font-weight: 600; }

    .nss-tabs-wrap { position: relative; }
    @media (max-width: 1023px) {
        .nss-tabs-wrap::after {
            content: '';
            position: absolute;
            top: 0; right: 0; bottom: 0; width: 45px;
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,1) 100%);
            pointer-events: none;
        }
    }

    .nss-areas .nss-tabs {
        display: flex;
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
        gap: 1.5rem;
        border-bottom: 1px solid var(--nss-line);
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .nss-areas .nss-tabs::-webkit-scrollbar { display: none; }

    @media (min-width: 768px) { .nss-areas-grid { margin-top: 3.5rem; } }

    @media (min-width: 1024px) {
        .nss-areas-grid { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: 3.5rem; }
        .nss-areas .nss-tabs-wrap { border-bottom: 0; border-left: 1px solid var(--nss-line); }
        .nss-areas .nss-tabs {
            flex-direction: column;
            gap: .25rem;
            overflow: visible;
            padding-bottom: 0;
            border-bottom: 0;
        }
        .nss-areas .nss-tab { margin-left: -1px; padding: .5rem 0 .5rem 1.25rem; border-bottom: 0; border-left: 2px solid transparent; font-size: 1.5rem; text-align: left; }
        .nss-areas .nss-tab.is-active { border-left-color: var(--nss-primary); }
    }

    /* harga */
    .nss-tickets { display: grid; gap: 1.5rem; }
    @media (min-width: 640px) { .nss-tickets { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .nss-ticket-body { padding: 1.5rem; flex: 1; }
    .nss-ticket-price { display: flex; align-items: baseline; gap: .375rem; margin-top: 1.5rem; }
    .nss-ticket-price .big { font-size: clamp(2.5rem, 6vw, 3rem); font-weight: 700; line-height: 1.1; }
    .nss-ticket-price .rp { font-size: 1.25rem; font-weight: 600; }
    .nss-ticket-list { display: grid; gap: .375rem; margin-top: 1.25rem; font-size: .875rem; color: var(--nss-muted); }
    .nss-ticket-foot { padding: .75rem 1.5rem 1.5rem; }
    .nss-pass .nss-perf span { left: 1.5rem; right: 1.5rem; }

    /* Callout tipis untuk opsi venue */
    .nss-venue-note { margin-top: 1.25rem; padding: 1rem 1.25rem; background: #fff; border: 1px solid var(--nss-line); border-radius: 10px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem 1.5rem; }
    .nss-venue-note p { font-size: .875rem; color: var(--nss-muted); line-height: 1.5; }
    .nss-venue-note strong { color: var(--nss-ink); font-weight: 600; }

    /* cara memesan */
    .nss-how { display: grid; gap: 2rem; }
    .nss-how li { padding-top: 1rem; border-top: 2px solid var(--nss-line); }
    .nss-how .n { font-size: 1.5rem; font-weight: 700; color: var(--nss-primary); }
    .nss-how h3 { margin-top: .5rem; font-weight: 600; }
    .nss-how p { margin-top: .375rem; font-size: .875rem; line-height: 1.6; color: var(--nss-muted); }
    @media (min-width: 640px) { .nss-how { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .nss-how { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.5rem; } }

    /* snack */
    .nss-prod-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2rem 1rem; margin-top: 2.5rem; }
    .nss-prod-img { aspect-ratio: 1 / 1; overflow: hidden; border-radius: 6px; background: #e5eaea; }
    .nss-prod-img img { width: 100%; height: 100%; object-fit: cover; }
    .nss-prod-grid h3 { margin-top: .75rem; font-weight: 600; }
    @media (min-width: 768px) { .nss-prod-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 3rem; } }
    @media (min-width: 1024px) { .nss-prod-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); column-gap: 1.5rem; } }

    /* Lokasi, jam operasional & kontak admin */
    .nss-loc-grid { display: grid; gap: 2rem; }
    @media (min-width: 768px) {
        .nss-loc-grid { grid-template-columns: minmax(0, 5fr) minmax(0, 6fr); gap: 2.5rem; align-items: stretch; }
    }
    .nss-loc-info { display: flex; flex-direction: column; justify-content: space-between; gap: 1.75rem; }
    .nss-loc-block { padding-top: 1.125rem; border-top: 1px solid var(--nss-line); }
    .nss-loc-label { display: block; font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--nss-muted); }
    .nss-loc-value { margin-top: .375rem; font-size: .9375rem; line-height: 1.65; color: var(--nss-ink); }
    .nss-loc-sub { display: block; margin-top: .25rem; font-size: .8125rem; color: var(--nss-muted); }
    .nss-loc-meta { display: grid; gap: 1.25rem; }
    @media (min-width: 480px) {
        .nss-loc-meta { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem; }
    }
    .nss-copy-btn { display: inline-flex; align-items: center; gap: .375rem; margin-top: .5rem; font-size: .8125rem; font-weight: 500; color: var(--nss-muted); cursor: pointer; background: none; border: 0; padding: 0; }
    .nss-copy-btn:hover { color: var(--nss-ink); }
    .nss-loc-phone { display: inline-block; margin-top: .375rem; font-size: 1rem; font-weight: 700; color: var(--nss-ink); text-decoration: underline; text-underline-offset: 3px; }
    .nss-loc-phone:hover { color: var(--nss-primary); }
    .nss-loc-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--nss-line); }
    .nss-loc-map { min-height: 18rem; border-radius: 10px; overflow: hidden; border: 1px solid var(--nss-line); background: var(--nss-paper); }
    @media (min-width: 768px) { .nss-loc-map { min-height: 21rem; } }
    .nss-loc-map iframe { display: block; width: 100%; height: 100%; min-height: inherit; border: 0; }

    /* Micro-interactions */
    .reveal-up {
        opacity: 0;
        transform: translateY(24px);
        transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .reveal-up.is-visible {
        opacity: 1;
        transform: translateY(0);
    }
    .nss-hero-img img, .nss-prod-img img, .nss-gal-img {
        transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .nss-hero-img:hover img, .nss-prod-grid li:hover .nss-prod-img img {
        transform: scale(1.05);
    }
    .nss-pass {
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .nss-pass:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px -10px rgba(0,0,0,0.08), 0 10px 15px -5px rgba(0,0,0,0.03);
    }
</style>

<div id="home" class="nss">

{{-- ========== HERO ========== --}}
<section class="nss-hero">
    <div class="nss-container nss-hero-grid">
        <div class="nss-hero-text reveal-up">
            <h1 class="nss-display nss-h1">Space to think.<br>Room to <span style="color: #DC143C">focus.</span></h1>

            <p>Lingkungan tenang dan profesional untuk belajar dan bekerja di Jatinangor. Buka setiap hari pukul 09.00 – 21.00 WIB.</p>
            <p class="price">
                Mahasiswa <strong class="nss-bold nss-num">Rp35.000</strong>,
                umum <strong class="nss-bold nss-num">Rp55.000</strong>, per hari.
            </p>

            <div class="nss-hero-cta">
                <a href="{{ url('/booking') }}" class="nss-btn">Pesan sekarang</a>
                <a href="#spaces" class="nss-link">Lihat area</a>
            </div>
        </div>

        <div class="nss-hero-img reveal-up" style="transition-delay: 150ms;">
            <img src="{{ asset('images/background.jpg') }}"
                onerror="this.src='{{ asset('images/background.png') }}'"
                alt="Needs Study Space">
        </div>
    </div>
</section>

{{-- ========== AREA DI DALAM ========== --}}
<section id="spaces" class="nss-sec nss-sec--white nss-areas"
         x-data="{
            area: 0,
            count: {{ $areas->count() }},
            touchX: 0,
            move(d, focusTab = false) {
                if (!this.count) return;
                this.area = (this.area + d + this.count) % this.count;
                if (focusTab) this.$nextTick(() => document.getElementById('home-area-' + this.area)?.focus());
            },
            swipe(x) { const dx = x - this.touchX; if (Math.abs(dx) > 45) this.move(dx < 0 ? 1 : -1); }
         }">
    <div class="nss-container">

        <div class="nss-sec-head reveal-up">
            <h2 class="nss-display nss-h2">Area di dalam <span style="color: #DC143C">NEEDS </span> study space</h2>
            <p>Semua area ada dalam satu tempat dan berlaku dengan tarif yang sama. Saat memesan, yang dipilih hanya tarifnya.</p>
        </div>

        @if($areas->isNotEmpty())
        <div class="nss-areas-grid reveal-up" style="transition-delay: 150ms;">

            <div>
                <div class="nss-gal-frame"
                     @touchstart.passive="touchX = $event.changedTouches[0].clientX"
                     @touchend.passive="swipe($event.changedTouches[0].clientX)">
                    @foreach($areas as $a)
                    @php
                        $areaImageNum = $loop->index + 1;
                        $localAreaImage = asset('images/area/area' . $areaImageNum . '.jpg');
                    @endphp
                    <figure class="nss-gal-slide" :class="{ 'is-active': area === {{ $loop->index }} }"
                            :aria-hidden="area !== {{ $loop->index }}">
                        <div class="nss-gal-fallback nss-display">{{ $a['type'] }}</div>
                        <img class="nss-gal-img" src="{{ $localAreaImage }}" onerror="this.src='{{ $a['image'] }}'" alt="{{ $a['type'] }}">
                    </figure>
                    @endforeach
                </div>
            </div>

            <div class="nss-areas-info">
                @if($areas->count() > 1)
                <div class="nss-tabs-wrap">
                    <div role="tablist" aria-label="Area" class="nss-tabs nss-display"
                        @keydown.right.prevent="move(1, true)" @keydown.left.prevent="move(-1, true)"
                        @keydown.down.prevent="move(1, true)" @keydown.up.prevent="move(-1, true)">
                        @foreach($areas as $a)
                        <button type="button" role="tab" id="home-area-{{ $loop->index }}" class="nss-tab"
                                :class="{ 'is-active': area === {{ $loop->index }} }"
                                :aria-selected="area === {{ $loop->index }}"
                                :tabindex="area === {{ $loop->index }} ? 0 : -1"
                                @click="area = {{ $loop->index }}">{{ $a['type'] }}</button>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="nss-stack" aria-live="polite">
                    @foreach($areas as $a)
                    <div :class="{ 'is-active': area === {{ $loop->index }} }" :aria-hidden="area !== {{ $loop->index }}">
                        <p class="nss-small nss-muted">Maks. {{ $a['capacity'] }} orang</p>
                        <p class="desc">{{ $a['description'] }}</p>

                        @if(count($a['facilities']))
                        <h3 class="fac">Fasilitas</h3>
                        <ul class="nss-facilities">
                            @foreach($a['facilities'] as $facility)
                            <li>
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $facility }}</span>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</section>

{{-- ========== HARGA ========== --}}
<section id="harga" class="nss-sec nss-sec--paper"
        x-data="{ seen: false }"
        x-init="const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { seen = true; io.disconnect() } }, { threshold: .35 }); io.observe($el)">
    <div class="nss-container nss-split">

        <div class="nss-split-head reveal-up">
            <h2 class="nss-display nss-h2">Harga</h2>
            <p>Tarif per hari, berlaku untuk semua area. Tidak ada biaya terpisah per ruangan.</p>
        </div>

        <div>
            <div class="nss-tickets">
                @foreach($tarifs as $t)
                <div class="nss-pass reveal-up" style="transition-delay: {{ $loop->index * 150 }}ms;">
                    <div class="nss-ticket-body">
                        <p class="nss-small nss-muted">Day pass</p>
                        <h3 class="nss-display" style="font-size:1.5rem;font-weight:700;line-height:1.2">{{ $t['name'] }}</h3>

                        <p class="nss-ticket-price">
                            <span class="nss-mark nss-display nss-num big" :class="{ 'is-on': seen }"><span class="rp">Rp</span>{{ $t['price'] }}</span>
                            <span class="nss-small nss-muted">/hari</span>
                        </p>

                        <ul class="nss-ticket-list">
                            <li>Akses ke semua area open space</li>
                            <li>Berlaku sesuai jadwal kunjungan pilihan</li>
                        </ul>
                    </div>

                    <div class="nss-perf" aria-hidden="true"><span></span></div>

                    <div class="nss-ticket-foot">
                        <a href="{{ url('/booking?tarif=' . $t['key']) }}" class="nss-btn nss-btn--block">Pesan tarif {{ strtolower($t['name']) }}</a>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="nss-venue-note reveal-up" style="transition-delay: 250ms;">
                <p><strong>Butuh ruang privat untuk rapat atau pelatihan?</strong> Tersedia juga opsi <em>Meeting &amp; Training Room</em> dengan paket sewa fleksibel di halaman reservasi.</p>
                <a href="{{ url('/booking') }}" class="nss-link">Cek opsi venue</a>
            </div>
        </div>
    </div>
</section>

{{-- ========== CARA MEMESAN ========== --}}
<section id="how" class="nss-sec nss-sec--white">
    <div class="nss-container nss-split">
        <div class="nss-split-head reveal-up">
            <h2 class="nss-display nss-h2">Cara memesan</h2>
            <p>Pemesanan mandiri, selesai dalam empat langkah singkat.</p>
        </div>

        <ol class="nss-how">
            <li class="reveal-up" style="transition-delay: 0ms;">
                <span class="n nss-display">1</span>
                <h3>Pilih tempat &amp; tarif</h3>
                <p>Pilih Open Space (Mahasiswa atau Umum) maupun ruang venue sesuai kebutuhan.</p>
            </li>
            <li class="reveal-up" style="transition-delay: 120ms;">
                <span class="n nss-display">2</span>
                <h3>Atur tanggal &amp; jam</h3>
                <p>Tentukan satu atau beberapa tanggal kunjungan beserta jam mulai dan selesai.</p>
            </li>
            <li class="reveal-up" style="transition-delay: 240ms;">
                <span class="n nss-display">3</span>
                <h3>Tambah snack (opsional)</h3>
                <p>Pilih kopi, camilan, atau catatan fasilitas tambahan bila diperlukan.</p>
            </li>
            <li class="reveal-up" style="transition-delay: 360ms;">
                <span class="n nss-display">4</span>
                <h3>Konfirmasi &amp; bayar</h3>
                <p>Isi data pemesan, pilih bayar online atau di tempat, lalu pantau tiketmu di <a href="{{ url('/booking/check') }}" style="text-decoration:underline;color:var(--nss-ink)">Cek Booking</a>.</p>
            </li>
        </ol>
    </div>
</section>

{{-- ========== SNACK & MINUMAN ========== --}}
@if(isset($products) && $products->count() > 0)
<section class="nss-sec nss-sec--paper">
    <div class="nss-container">
        <div class="nss-sec-head reveal-up">
            <h2 class="nss-display nss-h2">Snack dan minuman</h2>
            <p>Bisa ditambahkan saat memesan. Langsung diantar ke tempatmu.</p>
        </div>

        <ul class="nss-prod-grid">
            @foreach($products as $product)
            @php
                $productNameLower = strtolower($product->name);
                $localImage = '';

                if ($product->image_url) {
                    $localImage = $product->image_url;
                } elseif ($loop->index === 3 || str_contains($productNameLower, 'lays') || str_contains($productNameLower, 'chip')) {
                    $localImage = asset('images/produk/lays.png');
                } elseif (str_contains($productNameLower, 'butter') || str_contains($productNameLower, 'croissant')) {
                    $localImage = asset('images/produk/Butter.png');
                } elseif (str_contains($productNameLower, 'coffee') || str_contains($productNameLower, 'latte')) {
                    $localImage = asset('images/produk/coffelate.png');
                } elseif (str_contains($productNameLower, 'mineral') || str_contains($productNameLower, 'water') || str_contains($productNameLower, 'aqua')) {
                    $localImage = asset('images/produk/mineral.png');
                } else {
                    $localImage = asset('images/produk/coffelate.png');
                }
            @endphp
            <li class="reveal-up" style="transition-delay: {{ $loop->index * 100 }}ms;">
                <div class="nss-prod-img">
                    <img src="{{ $localImage }}" alt="{{ $product->name }}" loading="lazy">
                </div>
                <h3>{{ $product->name }}</h3>
                <p class="nss-small nss-muted nss-num">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

{{-- ========== LOKASI, JAM OPERASIONAL & KONTAK ADMIN ========== --}}
<section id="lokasi" class="nss-sec nss-sec--white" x-data="{ copied: false }">
    <div class="nss-container nss-split">
        <div class="nss-split-head reveal-up">
            <h2 class="nss-display nss-h2">Lokasi &amp; jam buka</h2>
            <p>Berada di koridor utama Jatinangor. Hubungi admin apabila membutuhkan bantuan arah atau informasi reservasi.</p>
        </div>

        <div class="nss-loc-grid reveal-up" style="transition-delay: 150ms;">
            <div class="nss-loc-info">
                <div class="nss-loc-meta" style="grid-template-columns: minmax(0, 1fr);">
                    <div class="nss-loc-block">
                        <span class="nss-loc-label">Alamat lengkap</span>
                        <p class="nss-loc-value">{{ $address }}</p>
                        <button type="button"
                                class="nss-copy-btn"
                                @click="navigator.clipboard?.writeText(@js($address)); copied = true; setTimeout(() => copied = false, 2000)">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2"/>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                            </svg>
                            <span x-text="copied ? 'Alamat tersalin' : 'Salin alamat'">Salin alamat</span>
                        </button>
                    </div>

                    <div class="nss-loc-meta">
                        <div class="nss-loc-block">
                            <span class="nss-loc-label">Jam operasional</span>
                            <p class="nss-loc-value nss-num"><strong>09.00 – 21.00 WIB</strong></p>
                            <span class="nss-loc-sub">Buka setiap hari (Senin – Minggu)</span>
                        </div>

                        <div class="nss-loc-block">
                            <span class="nss-loc-label">Kontak admin</span>
                            <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="nss-loc-phone nss-num">
                                {{ $adminPhoneDisplay }}
                            </a>
                            <span class="nss-loc-sub">WhatsApp aktif di jam operasional</span>
                        </div>
                    </div>
                </div>

                <div class="nss-loc-actions">
                    <a href="{{ $mapsSearchUrl }}" target="_blank" rel="noopener noreferrer" class="nss-btn">Buka Google Maps</a>
                    <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="nss-link">Chat WhatsApp admin</a>
                </div>
            </div>

            <div class="nss-loc-map">
                <iframe
                    src="{{ $mapsEmbedUrl }}"
                    title="Peta lokasi Needs Study Space Jatinangor"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

</div>


{{-- ========== FAQ ========== --}}
<section class="py-16 md:py-24 bg-white border-t border-n-border">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center mb-10">
            <h2 class="text-2xl font-bold text-n-charcoal">
                Frequently Asked Questions
            </h2>
            <p class="text-n-gray text-sm mt-2">
                Bantuan &amp; informasi seputar layanan Needs Study Space.
            </p>
        </div>

        <div class="border-t border-n-border" x-data="{ activeAccordion: null }">

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 0 ? null : 0"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Bagaimana cara melakukan reservasi di Needs Study Space?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 0" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 0" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 0" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Anda cukup masuk ke halaman <strong>Booking</strong>, pilih jenis tempat (Open Space atau Venue), tentukan tanggal, jam, serta jumlah pengunjung, lalu isi data pemesan dan pilih metode pembayaran secara mandiri <b>(Self-Service)</b>.
                </div>
            </div>

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 1 ? null : 1"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Apa syarat untuk mendapatkan tarif khusus Mahasiswa?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 1" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 1" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 1" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Saat memilih kategori pengunjung "Mahasiswa", Anda diwajibkan mengunggah foto Kartu Tanda Mahasiswa (KTM) yang valid pada formulir pemesanan. File KTM akan diverifikasi secara privat oleh admin kami.
                </div>
            </div>

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 2 ? null : 2"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Bagaimana cara mengecek status booking tanpa harus login?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 2" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 2" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 2" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Sistem kami menyimpan riwayat reservasi pada <b>Cookie</b> perangkat dan menyediakan pencarian mandiri. Anda bisa masuk ke menu <a href="{{ url('/booking/check') }}" class="font-semibold underline text-n-charcoal">Cek Booking</a> lalu masukkan kode booking atau nomor WhatsApp yang digunakan saat memesan.
                </div>
            </div>

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 3 ? null : 3"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Metode pembayaran apa saja yang didukung?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 3" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 3" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 3" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Anda dapat memilih <strong>Bayar Online</strong> secara instan melalui integrasi <em>payment gateway</em> (QRIS, Virtual Account bank, e-wallet) maupun <strong>Bayar di Tempat</strong> untuk mengunci jadwal reservasi lebih dulu dan melunasinya saat tiba di lokasi.
                </div>
            </div>

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 4 ? null : 4"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Bagaimana alur check-in saat tiba dan apakah boleh keluar-masuk area?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 4" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 4" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 4" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Setibanya di lokasi, cukup tunjukkan <strong>kode booking</strong> kepada staf di meja depan (atau selesaikan pembayaran di tempat bila memilih metode <em>onsite</em>). Pengunjung bebas keluar-masuk area selama jam operasional berlangsung pada tanggal reservasi yang aktif, serta dipersilakan membawa botol minum pribadi.
                </div>
            </div>

            <div class="border-b border-n-border">
                <button @click="activeAccordion = activeAccordion === 5 ? null : 5"
                        class="w-full flex items-center justify-between py-5 text-left focus:outline-none">
                    <span class="font-medium text-n-charcoal text-base">
                        Kapan jam operasional Needs Study Space dan bagaimana jika butuh bantuan?
                    </span>
                    <span class="text-n-primary ml-4">
                        <svg x-show="activeAccordion !== 5" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <svg x-show="activeAccordion === 5" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                    </span>
                </button>
                <div x-show="activeAccordion === 5" x-cloak class="pb-5 text-n-gray text-sm leading-relaxed">
                    Needs Study Space buka setiap hari pukul <strong>09.00 – 21.00 WIB</strong> di {{ $address }}. Jika ada pertanyaan atau kendala reservasi, Anda dapat menghubungi admin melalui WhatsApp di <a href="{{ $adminWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="underline font-medium">{{ $adminPhoneDisplay }}</a>.
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: "0px 0px -50px 0px"
        });

        document.querySelectorAll('.reveal-up').forEach((el) => {
            observer.observe(el);
        });
    });
</script>

@endsection