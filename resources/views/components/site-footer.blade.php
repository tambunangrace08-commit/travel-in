<footer class="site-footer">
    <div class="site-container site-footer__top">
        <div>
            <div class="site-footer__columns">
                <section class="site-footer__column">
                    <h2>Jelajahi</h2>
                    <ul>
                        <li><a href="{{ route('home') }}">Beranda</a></li>
                        <li><a href="{{ route('trips.search') }}">Paket perjalanan</a></li>
                        <li><a href="{{ route('home') }}#tentang">Tentang</a></li>
                        <li><a href="{{ route('home') }}#kontak">Kontak</a></li>
                    </ul>
                </section>

                <section class="site-footer__column" id="kontak">
                    <h2>Kontak</h2>
                    <p>Informasi kontak pengemudi tersedia pada detail pesanan Anda.</p>
                    <div class="site-footer__social" aria-label="Ikon media sosial">
                        <span class="site-footer__social-icon" role="img" aria-label="Instagram">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="3" width="18" height="18" rx="5" />
                                <circle cx="12" cy="12" r="4" />
                                <circle cx="18" cy="6" r="1" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                        <span class="site-footer__social-icon" role="img" aria-label="Facebook">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.8v8h3.4Z" />
                            </svg>
                        </span>
                        <span class="site-footer__social-icon" role="img" aria-label="WhatsApp">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.5-4.1A8 8 0 1 1 20 11.5Z" />
                                <path d="M9 8.5c.4 2.2 2.3 4.1 4.5 4.5l1-1 2 1c-.2 1.2-1.2 2-2.4 2-3.6-.4-6.2-3-6.6-6.6 0-1.2.8-2.2 2-2.4l1 2-1.5 1.5" />
                            </svg>
                        </span>
                    </div>
                </section>

                <section class="site-footer__column">
                    <h2>Tentang Travel-in</h2>
                    <p>Temukan perjalanan antarkota yang sesuai dengan rute, tanggal, dan kebutuhan kursi Anda.</p>
                </section>
            </div>
        </div>

        <a class="site-footer__logo-link" href="{{ route('home') }}" aria-label="Travel-in, beranda">
            <x-application-logo class="site-footer__logo" />
        </a>
    </div>

    <div class="site-footer__bottom">
        © 2026 travel-in. Semua hak dilindungi.
    </div>
</footer>
