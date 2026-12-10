<x-public-layout title="Temukan tumpangan antarkota">
    <div class="home-shell">
        <section class="home-hero scroll-reveal" data-reveal>
            <div class="home-hero__copy">
                <p class="home-hero__eyebrow">Perjalanan antarkota jadi mudah</p>
                <h1 class="home-hero__title">Tujuan driver, pilihan perjalanan Anda.</h1>
                <p class="home-hero__description">Cari tumpangan dari driver dengan rute yang sesuai. Pilih kota asal, tujuan, tanggal, dan kursi yang dibutuhkan.</p>
                <a class="home-hero__cta" href="#cari-perjalanan">Mulai cari perjalanan</a>
            </div>
            <div class="home-hero__illustration" aria-label="Ilustrasi perjalanan Travel-in">
                <x-application-logo class="home-hero__logo" />
            </div>
        </section>

        <section class="home-search scroll-reveal" id="cari-perjalanan" data-reveal>
            <h2>Cari perjalanan</h2>
            <p class="home-search__description">Masukkan rute, tanggal, dan jumlah kursi untuk melihat perjalanan yang tersedia.</p>
            <div class="home-hero__form">
                @include('components.trip-search-form', ['showSort' => false])
            </div>
        </section>

        <section class="home-about scroll-reveal" id="tentang" data-reveal>
            <h2>Rencanakan perjalanan sesuai kebutuhan</h2>
            <p class="home-about__description">Atur pencarian perjalanan antarkota dengan beberapa pilihan sederhana.</p>
            <div class="home-feature-grid">
                <article class="home-feature scroll-reveal" data-reveal>
                    <h3>Pilih rute</h3>
                    <p>Tentukan kota asal dan kota tujuan untuk menemukan rute yang sesuai.</p>
                </article>
                <article class="home-feature scroll-reveal" data-reveal>
                    <h3>Tentukan tanggal</h3>
                    <p>Gunakan tanggal keberangkatan untuk mencari perjalanan yang tersedia.</p>
                </article>
                <article class="home-feature scroll-reveal" data-reveal>
                    <h3>Atur jumlah kursi</h3>
                    <p>Sesuaikan jumlah kursi dengan kebutuhan perjalanan Anda.</p>
                </article>
            </div>
        </section>
    </div>
</x-public-layout>
