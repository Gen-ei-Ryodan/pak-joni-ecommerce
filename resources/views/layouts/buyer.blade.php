<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name'))</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#b91c1c">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Jomoto">
        <link rel="apple-touch-icon" href="/images/pwa-icon-192.png">
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }
        </script>

        <link rel="stylesheet" href="{{ asset('assets/css/reset.css') }}?v=4">
        <link rel="stylesheet" href="{{ asset('assets/css/variables.css') }}?v=3">
        <link rel="stylesheet" href="{{ asset('assets/css/layout.css') }}?v=4">
        <link rel="stylesheet" href="{{ asset('assets/css/navbar.css') }}?v=5">
        <link rel="stylesheet" href="{{ asset('assets/css/button.css') }}?v=3">
        <link rel="stylesheet" href="{{ asset('assets/css/card.css') }}?v=3">
        <link rel="stylesheet" href="{{ asset('assets/css/homepage.css') }}?v=8">
        <link rel="stylesheet" href="{{ asset('assets/css/product.css') }}?v=2">
        <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=9">

        <link rel="stylesheet" href="https://unpkg.com/lenis@1.2.3/dist/lenis.css">
        <script src="https://unpkg.com/lenis@1.2.3/dist/lenis.min.js"></script>

        <style>
            .navbar .mobile-account-link {display:none}
            @media (max-width:960px) {
                .navbar .mobile-account-link {display:inline-flex;align-items:center;min-height:44px;padding:0 8px}
                #pwa-install-banner {width:min(440px,92vw);box-sizing:border-box;bottom:max(12px,env(safe-area-inset-bottom))!important;border-radius:16px!important}
            }
            @keyframes curtainDown {
                from { transform: translateY(0); }
                to { transform: translateY(100%); }
            }
            @keyframes curtainUp {
                from { transform: translateY(100%); }
                to { transform: translateY(0); }
            }
        </style>
        @stack('head')
    </head>
    <body>
        <div class="page" id="pageWrap">
            <header class="navbar {{ request()->routeIs('buyer.home') ? '' : 'navbar-white' }}" id="mainNavbar">
                <div class="container navbar-inner">
                    <a class="brand" href="{{ url('/') }}">
                        <img src="{{ asset('assets/images/jomotologo.png') }}" alt="{{ config('app.name') }}" class="brand-logo-img">
                    </a>

                    <button class="mobile-menu-toggle" aria-label="Toggle menu" data-mobile-toggle>
                        <span></span><span></span><span></span>
                    </button>

                    <nav class="nav-links" data-nav-menu>
                        <a href="{{ route('buyer.home') }}">Beranda</a>
                        @auth
                            <a class="mobile-account-link" href="{{ route('buyer.orders.index') }}">Pesanan saya</a>
                        @endauth

                        @php
                            use App\Models\CategoryType;
                            use App\Models\Brand;
                            $navCategoryTypes = CategoryType::where('is_active', true)->orderBy('sort_order')->get();
                        @endphp
                         <div class="nav-dropdown">
                             <button class="nav-dropdown-toggle" data-dropdown-toggle="produk">Produk <span class="dd-arrow">&#9662;</span></button>
                             <div class="nav-dropdown-menu nav-product-menu" data-dropdown-menu="produk">
                                 @php
                                     $navCategoryMap = $navCategoryTypes->keyBy(fn ($ct) => strtolower(trim($ct->slug)));
                                      $navProductCards = [
                                          ['slug' => 'motor', 'label' => 'Motor', 'eyebrow' => 'Kendaraan harian', 'image' => 'MOTOR.jpeg'],
                                          ['slug' => 'atv', 'label' => 'ATV', 'eyebrow' => 'Petualangan tanpa batas', 'image' => 'ATV.jpeg'],
                                          ['slug' => 'sparepart', 'label' => 'Part Mechanic Support', 'eyebrow' => 'Suku cadang pilihan', 'image' => 'PARTS.jpeg'],
                                      ];
                                 @endphp

                                 <div class="nav-product-heading">
                                     <span class="nav-product-kicker">Jelajahi koleksi</span>
                                     <span class="nav-product-title">Pilih kebutuhan Anda</span>
                                 </div>

                                  <div class="nav-product-categories">
                                       @foreach($navProductCards as $card)
                                           @php
                                               $ct = $navCategoryMap->get($card['slug']);
                                           @endphp
                                           @if($ct)
                                               <div class="nav-product-category">
                                                   <a class="nav-product-card" href="{{ route('buyer.product.choose', ['categoryType' => $ct->slug]) }}">
                                                      <span class="nav-product-image"><img src="{{ asset($card['image']) }}" alt="{{ $card['label'] }}"></span>
                                                      <span class="nav-product-card-copy">
                                                          <span class="nav-product-eyebrow">{{ $card['eyebrow'] }}</span>
                                                          <strong>{{ $card['label'] }}</strong>
                                                      </span>
                                                      <span class="nav-product-arrow" aria-hidden="true">&#8594;</span>
                                                  </a>
                                              </div>
                                          @endif
                                      @endforeach
                                  </div>

                                  <div class="nav-product-divider"></div>
                                  <div class="nav-catalog-links">
                                      @foreach(['buyer.price-list' => 'Daftar Harga (PDF)', 'buyer.part-catalog' => 'Katalog Parts (PDF)'] as $catalogRoute => $label)
                                          <a class="nav-catalog-card" href="{{ route($catalogRoute) }}">
                                              <span class="nav-catalog-icon" aria-hidden="true">
                                                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                                                      <path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8M8 16h6"/>
                                                  </svg>
                                              </span>
                                              <span>{{ $label }}</span>
                                          </a>
                                      @endforeach
                                  </div>
                             </div>
                         </div>

                        <div class="nav-dropdown">
                            <button class="nav-dropdown-toggle" data-dropdown-toggle="beritaacara">Berita dan Acara <span class="dd-arrow">&#9662;</span></button>
                            <div class="nav-dropdown-menu" data-dropdown-menu="beritaacara">
                                <a href="{{ route('buyer.news.index') }}">Berita</a>
                                <a href="{{ route('buyer.events.index') }}">Acara</a>
                            </div>
                        </div>

                        <div class="nav-dropdown">
                            <button class="nav-dropdown-toggle" data-dropdown-toggle="lainnya">Lainnya <span class="dd-arrow">&#9662;</span></button>
                            <div class="nav-dropdown-menu" data-dropdown-menu="lainnya">
                                <a href="{{ route('buyer.about') }}">Tentang Kami</a>
                                <a href="{{ route('buyer.showroom') }}">Showroom</a>
                                <a href="{{ route('buyer.careers.index') }}">Karir</a>
                                <a href="{{ route('buyer.internal-activities.index') }}">Kegiatan Internal</a>
                            </div>
                        </div>
                    </nav>

                    <div class="nav-cta">
                        <a class="mobile-account-link nav-icon-btn" href="{{ auth()->check() ? route('buyer.profile.edit') : route('auth.login') }}" aria-label="Akun saya">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        </a>
                        <button class="nav-icon-btn" aria-label="Search" data-search-toggle>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                            </svg>
                        </button>

                        @auth
                            @php $cartCount = auth()->user()->cart?->items()->count() ?? 0; @endphp
                            <a class="nav-cart-icon" href="{{ route('buyer.cart.index') }}">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                                </svg>
                                @if($cartCount > 0)
                                    <span class="cart-badge">{{ $cartCount }}</span>
                                @endif
                            </a>
                            <div class="user-dropdown-wrap">
                                <a class="user-dropdown-trigger" href="{{ url('/dashboard') }}">{{ auth()->user()->name }}</a>
                                <div class="user-dropdown-menu">
                                    <a href="{{ route('buyer.profile.edit') }}">Profile Saya</a>
                                    <a href="{{ route('buyer.wishlist.index') }}">Wishlist</a>
                                    <a href="{{ route('buyer.orders.index') }}">My Orders</a>
                                    <form method="post" action="{{ url('/logout') }}">
                                        @csrf
                                        <button type="submit">Logout</button>
                                    </form>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>

                <div class="search-overlay" data-search-overlay style="display:none;">
                    <div class="container">
                        <form class="search-form" action="{{ route('buyer.search') }}" method="get">
                            <input type="text" name="q" placeholder="Cari motor, sparepart, SKU..." class="search-input" autocomplete="off">
                            <button type="submit" class="search-submit">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            </button>
                            <button type="button" class="search-close" data-search-close>&#10005;</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="{{ request()->routeIs('buyer.home') ? '' : 'main-with-navbar' }}">
                @yield('content')
            </main>

            <footer class="site-footer">
                <div class="container">
                    <div class="footer-grid">
                        <div class="footer-col footer-brand">
                            <div class="footer-logo">{{ config('app.name') }}</div>
                            <p class="footer-desc">Dealer resmi motor WMOTO, SM SPORT, CFMOTO, ZONTES, dan ZEEHO. Menyediakan motor berkualitas, suku cadang asli, dan layanan purna jual terbaik di Indonesia.</p>
                            <div class="footer-social">
                                <a href="{{ config('app.social.facebook') }}" target="_blank" rel="noopener" aria-label="Facebook"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
                                <a href="{{ config('app.social.instagram') }}" target="_blank" rel="noopener" aria-label="Instagram"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
                                <a href="mailto:{{ config('app.social.email') }}" aria-label="Email"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></a>
                                <a href="https://wa.me/{{ config('app.social.whatsapp_link') }}" target="_blank" rel="noopener" aria-label="WhatsApp"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg></a>
                                <a href="https://www.tiktok.com/@jomoto.center" target="_blank" rel="noopener" aria-label="TikTok"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg></a>
                            </div>
                        </div>

                        <div class="footer-col">
                            <h4 class="footer-heading">Link Cepat</h4>
                            <ul class="footer-links">
                                <li><a href="{{ route('buyer.home') }}">Beranda</a></li>
                                <li><a href="{{ route('buyer.home') }}#produk">Produk</a></li>
                                <li><a href="{{ route('buyer.price-list') }}">Daftar Harga</a></li>
                                <li><a href="{{ route('buyer.part-catalog') }}">Part Katalog</a></li>
                                <li><a href="{{ route('buyer.showroom') }}">Showroom</a></li>
                            </ul>
                        </div>

                        <div class="footer-col">
                            <h4 class="footer-heading">Perusahaan</h4>
                            <ul class="footer-links">
                                <li><a href="{{ route('buyer.about') }}">Tentang Kami</a></li>
                                <li><a href="{{ route('buyer.news.index') }}">Berita</a></li>
                                <li><a href="{{ route('buyer.events.index') }}">Acara</a></li>
                                <li><a href="{{ route('buyer.careers.index') }}">Karir</a></li>

                            </ul>
                        </div>

                        <div class="footer-col">
                            <h4 class="footer-heading">Kontak</h4>
                            <ul class="footer-links footer-contact">
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>Jl Kapasari No 73 Surabaya</span>
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                    <span>{{ config('app.social.whatsapp') }}</span>
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                    <span>{{ config('app.social.email') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="footer-bottom">
                        <div>&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</div>
                        <div class="footer-bottom-links">
                            <a href="#">Privacy Policy</a>
                            <a href="#">Terms of Service</a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>

        {{-- Floating PWA Install & Notification Bar --}}
        <div id="pwa-install-banner" style="display: none; position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 9999; background: #1f2937; color: #fff; padding: 12px 20px; border-radius: 9999px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3); align-items: center; gap: 12px; font-size: 14px; max-width: 90vw;">
            <img src="/images/pwa-icon-192.png" alt="Logo" style="width: 28px; height: 28px; border-radius: 6px;">
            <span>Pasang aplikasi <strong>Jomoto</strong> di layar utama Anda!</span>
            <button onclick="triggerPwaInstall()" style="background: #b91c1c; color: #fff; border: none; padding: 6px 14px; border-radius: 9999px; font-weight: 600; cursor: pointer;">Pasang</button>
            <button aria-label="Tutup pemberitahuan instalasi" onclick="dismissPwaInstall()" style="background: transparent; color: #9ca3af; border: none; font-size: 18px; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <script src="{{ asset('assets/js/app.js') }}" defer></script>
        <script>
        // Lenis smooth scroll — disable on mobile for better native feel
        (function() {
            if (window.innerWidth < 768) { window.__lenis = null; return; }
            var lenis = new Lenis({
                duration: 1.4,
                easing: function(t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)) },
                wheelMultiplier: 0.8,
                touchMultiplier: 0.8,
                infinite: false
            });
            window.__lenis = lenis;
            function raf(time) {
                lenis.raf(time);
                requestAnimationFrame(raf);
            }
            requestAnimationFrame(raf);
        })();

        // Navbar scroll effect
        (function() {
            var navbar = document.getElementById('mainNavbar');
            if (!navbar) return;
            function onScroll() {
                if (window.scrollY > 50) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
            }
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        })();

        function showAuthConfirm(e) {
            if (e && e.preventDefault) e.preventDefault();
            var overlay = document.createElement('div');
            overlay.className = 'auth-confirm-overlay';
            overlay.innerHTML = '<div class="auth-confirm-modal">' +
                '<h3>Selamat Datang di</h3>' +
                '<h3>{{ config('app.name') }}</h3>' +
                '<p>Silakan pilih salah satu:</p>' +
                '<div class="popup-actions">' +
                    '<a href="{{ route('auth.login') }}" class="popup-btn">' +
                        '<img src="{{ asset('images/popup/biru.png') }}" alt="Login">' +
                    '</a>' +
                    '<button class="popup-btn" onclick="dismissGuestPopup(event)">' +
                        '<img src="{{ asset('images/popup/kuning.png') }}" alt="Jelajahi Sekarang">' +
                    '</button>' +
                '</div>' +
            '</div>';
            document.body.appendChild(overlay);
        }

        // Page transition — CSS @keyframes, fixed 1000ms
        (function() {
            var DURATION = 1000;
            var overlay = document.createElement('div');
            overlay.id = 'pageTransitionOverlay';
            overlay.style.cssText = 'position:fixed;inset:0;z-index:99998;background:#fff;pointer-events:none;';
            document.body.appendChild(overlay);

            // ENTER: putih turun ke bawah — konten muncul dari atas
            overlay.style.transform = 'translateY(0)';
            overlay.style.animation = 'curtainDown ' + DURATION + 'ms cubic-bezier(0.4,0,0.2,1) forwards';

            // EXIT: link diklik — putih naik dari bawah nutup halaman
            var isLeaving = false;
            document.addEventListener('click', function(e) {
                var link = e.target.closest('a');
                if (!link) return;
                var href = link.getAttribute('href');
                if (!href || href.startsWith('http') || href.startsWith('#') ||
                    href.startsWith('mailto:') || href.startsWith('tel:') ||
                    href.startsWith('javascript:') || link.hasAttribute('download') ||
                    link.hasAttribute('data-no-transition') || e.ctrlKey || e.metaKey || e.shiftKey) return;
                if (!document.getElementById('pageWrap') || isLeaving) return;
                e.preventDefault();
                isLeaving = true;
                overlay.style.transform = 'translateY(100%)';
                overlay.style.animation = 'curtainUp ' + DURATION + 'ms cubic-bezier(0.4,0,0.2,1) forwards';
                setTimeout(function() { window.location.href = href; }, DURATION);
            }, true);
        })();

        function dismissGuestPopup(e) {
            if (e && e.preventDefault) e.preventDefault();
            var overlay = document.querySelector('.auth-confirm-overlay');
            if (overlay) overlay.remove();
        }

        // Password show/hide toggle
        document.querySelectorAll('.password-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var targetId = this.getAttribute('data-toggle');
                var input = document.getElementById(targetId);
                var eyeOpen = this.querySelector('.eye-open');
                var eyeClosed = this.querySelector('.eye-closed');
                if (input.type === 'password') {
                    input.type = 'text';
                    eyeOpen.style.display = 'none';
                    eyeClosed.style.display = 'block';
                } else {
                    input.type = 'password';
                    eyeOpen.style.display = 'block';
                    eyeClosed.style.display = 'none';
                }
            });
        });

        // PWA Install Prompt Banner
        var deferredPrompt = null;
        var banner = document.getElementById('pwa-install-banner');
        function showInstallBanner() {
            if (!window.matchMedia('(display-mode: standalone)').matches && !navigator.standalone && !sessionStorage.getItem('install-dismissed')) {
                banner.style.display = 'flex';
            }
        }
        if (window.matchMedia('(max-width: 960px)').matches) showInstallBanner();
        window.addEventListener('appinstalled', dismissPwaInstall);
        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            deferredPrompt = e;
            var installBanner = document.getElementById('pwa-install-banner');
            showInstallBanner();
        });

        function triggerPwaInstall() {
            var installBanner = document.getElementById('pwa-install-banner');
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function(choiceResult) {
                    if (choiceResult.outcome === 'accepted') {
                        console.log('User installed the PWA');
                    }
                    deferredPrompt = null;
                    if (installBanner) installBanner.style.display = 'none';
                });
            } else {
                banner.querySelector('span').textContent = /iPhone|iPad|iPod/.test(navigator.userAgent)
                    ? 'Di Safari, pilih Bagikan lalu Tambah ke Layar Utama.'
                    : 'Buka menu browser lalu pilih Instal aplikasi atau Tambahkan ke layar utama jika tersedia.';
                banner.querySelector('button').hidden = true;
            }
        }

        function dismissPwaInstall() {
            var installBanner = document.getElementById('pwa-install-banner');
            if (installBanner) installBanner.style.display = 'none';
            sessionStorage.setItem('install-dismissed', '1');
        }

        // Push Notification Helper
        function requestNotificationPermission() {
            if (!('Notification' in window)) {
                alert('Browser ini tidak mendukung notifikasi web.');
                return;
            }
            Notification.requestPermission().then(function(permission) {
                if (permission === 'granted') {
                    if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                        navigator.serviceWorker.ready.then(function(reg) {
                            reg.showNotification('Jomoto Center', {
                                body: 'Notifikasi berhasil diaktifkan!',
                                icon: '/images/pwa-icon-192.png'
                            });
                        });
                    } else {
                        new Notification('Jomoto Center', {
                            body: 'Notifikasi berhasil diaktifkan!',
                            icon: '/images/pwa-icon-192.png'
                        });
                    }
                }
            });
        }
        </script>
        @stack('scripts')
    </body>
</html>
