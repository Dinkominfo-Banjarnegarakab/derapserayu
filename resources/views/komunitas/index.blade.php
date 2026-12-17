<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komunitas Banjarnegara | {{ $siteSettings['site_name'] }}</title>
    <meta name="description" content="Temukan dan jelajahi komunitas aktif di Kabupaten Banjarnegara bersama {{ $siteSettings['site_name'] }}.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; color: #0b3954; background: #f3f9fc; }
        a { text-decoration: none; color: inherit; }

        .topbar { height: 38px; background: #063f60; color: #fff; }
        .topbar-inner { width: min(1300px, calc(100% - 40px)); height: 100%; margin: auto; display: flex; align-items: center; justify-content: space-between; font-size: 10px; font-weight: 600; }
        .topbar-left, .topbar-right { display: flex; align-items: center; gap: 17px; }
        .topbar-item { display: flex; align-items: center; gap: 6px; white-space: nowrap; }
        .topbar-item i { color: #72e3fa; }
        .topbar-weather-icon { font-size: 12px; }
        .topbar-divider { width: 1px; height: 13px; background: rgba(255, 255, 255, .25); }
        .topbar-right a { color: #fff; text-decoration: none; opacity: .88; transition: .2s; }
        .topbar-right a:hover { color: #72e3fa; }

        .main-header { padding-top: 10px; position: relative; z-index: 40; margin-bottom: 14px; }
        .header-card { width: min(1300px, calc(100% - 40px)); min-height: 76px; margin: auto; padding: 8px 20px; border-radius: 24px; background: rgba(255,255,255,.94); border: 1px solid rgba(255,255,255,.95); box-shadow: 0 15px 40px rgba(7,63,94,.10); backdrop-filter: blur(18px); display: flex; align-items: center; justify-content: space-between; gap: 20px; position: relative; }
        .brand img { width: 180px; height: auto; display: block; }
        .main-nav { display: flex; align-items: center; gap: 6px; }
        .main-nav > a { padding: 8px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; color: #315468; transition: .2s; white-space: nowrap; }
        .main-nav > a:hover { background: #e8f6fb; color: #0891b2; }
        .main-nav > a.active { background: #08add5; color: #fff; }
        .nav-dropdown { position: relative; }
        .nav-dropdown summary { list-style: none; cursor: pointer; padding: 8px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; color: #315468; display: inline-flex; align-items: center; gap: 6px; }
        .nav-dropdown summary::-webkit-details-marker { display: none; }
        .nav-dropdown-menu { position: absolute; top: calc(100% + 8px); left: 0; min-width: 210px; background: #fff; border: 1px solid #dcebf2; border-radius: 16px; padding: 8px; box-shadow: 0 18px 40px rgba(7,63,94,.12); display: grid; gap: 2px; z-index: 50; }
        .nav-dropdown-menu a { padding: 9px 12px; border-radius: 10px; font-size: 13px; font-weight: 500; color: #244a5e; }
        .nav-dropdown-menu a:hover { background: #eff9fc; color: #0891b2; }

        .account-actions { position: relative; display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .account-actions a, .account-menu summary { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 40px; padding: 0 13px; border: 1px solid #dcecf2; border-radius: 22px; background: #fff; color: #073f5e; cursor: pointer; font-size: 11px; font-weight: 700; list-style: none; text-decoration: none; white-space: nowrap; }
        .account-actions a:hover, .account-menu summary:hover, .account-menu[open] summary { border-color: #08add5; color: #08add5; }
        .account-actions .account-register { border-color: #08add5; background: #08add5; color: #fff; }
        .account-actions .account-register:hover { background: #078fb0; color: #fff; }
        .account-menu { position: relative; }
        .account-menu summary::-webkit-details-marker { display: none; }
        .account-menu summary > i:first-child { font-size: 14px; }
        .account-menu summary span { max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .account-menu .account-dropdown { position: absolute; top: calc(100% + 8px); right: 0; min-width: 215px; padding: 8px; border: 1px solid #dcecf2; border-radius: 16px; background: #fff; box-shadow: 0 18px 40px rgba(7,63,94,.14); z-index: 60; display: grid; gap: 3px; }
        .account-dropdown-name { padding: 8px 10px; border-bottom: 1px solid #edf5f8; font-size: 11px; color: #678392; word-break: break-all; }
        .account-menu .account-dropdown a, .account-menu .account-dropdown button { justify-content: flex-start; width: 100%; min-height: 36px; padding: 0 10px; border: 0 !important; border-radius: 10px; background: transparent !important; color: #073f5e; font-size: 12px; font-weight: 600; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 8px; }
        .account-menu .account-dropdown a:hover, .account-menu .account-dropdown button:hover { background: #e8f8fc !important; color: #08add5; }
        .account-menu .account-dropdown form { margin: 0; }

        .hero { padding: 48px 5% 36px; background: linear-gradient(135deg, #063f60 0%, #0a638d 60%, #08add5 100%); color: #fff; }
        .hero-inner { max-width: 1200px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px; }
        .hero-badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.15); font-size: 12px; font-weight: 600; margin-bottom: 14px; }
        .hero h1 { font-family: 'Playfair Display', serif; font-size: clamp(30px, 4vw, 44px); line-height: 1.15; margin-bottom: 10px; }
        .hero p { max-width: 600px; color: #d8eef7; font-size: 15px; line-height: 1.65; }
        .hero-cta { display: inline-flex; align-items: center; gap: 8px; padding: 12px 22px; border-radius: 999px; background: #fff; color: #063f60; font-size: 14px; font-weight: 700; box-shadow: 0 12px 26px rgba(0,0,0,.15); transition: .2s; }
        .hero-cta:hover { transform: translateY(-2px); background: #eaf9fd; }

        .container { max-width: 1200px; margin: 0 auto; padding: 32px 5% 60px; }

        .filter-bar { background: #fff; border: 1px solid #dfedf4; border-radius: 18px; padding: 16px; display: grid; grid-template-columns: 1.4fr 1fr 1fr auto; gap: 12px; margin-bottom: 28px; box-shadow: 0 8px 24px rgba(7,63,94,.04); }
        .filter-bar input, .filter-bar select { height: 42px; padding: 0 14px; border: 1px solid #d4e5ee; border-radius: 10px; font-family: inherit; font-size: 13px; color: #0b3954; background: #f8fbfd; outline: none; }
        .filter-bar input:focus, .filter-bar select:focus { border-color: #08add5; background: #fff; }
        .filter-btn { height: 42px; padding: 0 20px; border: none; border-radius: 10px; background: #08add5; color: #fff; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }

        .grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 22px; }
        .card { background: #fff; border: 1px solid #dfedf4; border-radius: 20px; padding: 22px; display: flex; flex-direction: column; gap: 14px; box-shadow: 0 10px 28px rgba(7,63,94,.05); transition: .2s; }
        .card:hover { transform: translateY(-3px); border-color: #9adff0; }
        .card-head { display: flex; align-items: center; gap: 14px; }
        .card-logo { width: 56px; height: 56px; border-radius: 14px; object-fit: cover; border: 1px solid #e1eff5; background: #eef8fc; flex-shrink: 0; }
        .card-avatar { width: 56px; height: 56px; border-radius: 14px; background: linear-gradient(135deg, #063f60, #08add5); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 700; flex-shrink: 0; }
        .card-cat { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #e8f7fc; color: #088eb0; font-size: 11px; font-weight: 700; margin-bottom: 4px; }
        .card h3 { font-size: 18px; color: #063f60; line-height: 1.3; }
        .card-desc { color: #567384; font-size: 13.5px; line-height: 1.65; flex: 1; }
        .card-meta { display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px; color: #6e8897; padding-top: 10px; border-top: 1px solid #edf5f9; }
        .card-link { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 14px; border-radius: 10px; background: #f0f9fc; color: #065f7c; font-size: 13px; font-weight: 700; transition: .2s; }
        .card-link:hover { background: #08add5; color: #fff; }

        .empty-state { background: #fff; border: 1px dashed #c8dfeb; border-radius: 20px; padding: 54px 24px; text-align: center; color: #647f8e; }
        .empty-state i { font-size: 40px; color: #08add5; margin-bottom: 14px; }
        .empty-state h3 { color: #063f60; font-size: 20px; margin-bottom: 8px; }
        .empty-state p { max-width: 480px; margin: 0 auto 20px; font-size: 14px; line-height: 1.6; }

        .footer { background: #063f60; color: #d5e7f1; text-align: center; padding: 24px 5%; font-size: 13px; }

        @media (max-width: 980px) {
            .main-nav { display: none; }
            .filter-bar { grid-template-columns: 1fr; }
            .grid { grid-template-columns: 1fr; }
        }
    </style>
    @include('partials.site-theme-styles')
</head>
<body>
    <div class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <div class="topbar-item">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    Banjarnegara
                </div>
                <div class="topbar-item">
                    <span class="topbar-weather-icon" aria-hidden="true">🌤️</span>
                    <span>--°C</span>
                </div>
                <div class="topbar-divider" aria-hidden="true"></div>
                <div class="topbar-item">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    {{ now()->locale('id')->translatedFormat('l, j F Y') }}
                </div>
            </div>
            <div class="topbar-right" aria-label="Tautan layanan dan media sosial">
                <a href="https://ppid.banjarnegarakab.go.id/" target="_blank" rel="noopener noreferrer">
                    <i class="fa-regular fa-newspaper" aria-hidden="true"></i> PPID
                </a>
                <a href="https://www.instagram.com/mpp.banjarnegara/" target="_blank" rel="noopener noreferrer">
                    <i class="fa-solid fa-headset" aria-hidden="true"></i> Layanan Publik
                </a>
                <a href="https://banjarnegarakab.go.id/" target="_blank" rel="noopener noreferrer">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i> Kontak
                </a>
                <a href="{{ $siteSettings['instagram_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram Pemerintah Kabupaten Banjarnegara" title="Instagram">
                    <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                </a>
                <a href="{{ $siteSettings['facebook_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook Pemerintah Kabupaten Banjarnegara" title="Facebook">
                    <i class="fa-brands fa-facebook" aria-hidden="true"></i>
                </a>
                <a href="{{ $siteSettings['youtube_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube Pemerintah Kabupaten Banjarnegara" title="YouTube">
                    <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                </a>
                <a href="{{ $siteSettings['x_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="X Pemerintah Kabupaten Banjarnegara" title="X">
                    <i class="fa-brands fa-x-twitter" aria-hidden="true"></i>
                </a>
                <a href="{{ $siteSettings['tiktok_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok Pemerintah Kabupaten Banjarnegara" title="TikTok">
                    <i class="fa-brands fa-tiktok" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>

    <header class="main-header">
        <div class="header-card">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ $siteLogoUrl }}" alt="{{ $siteSettings['site_name'] }}">
            </a>

            <nav class="main-nav" aria-label="Navigasi utama">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('articles.index') }}">Artikel</a>
                <a href="{{ route('about') }}">Tentang Kami</a>
                <a href="{{ route('galeri') }}">Galeri</a>
                <a href="{{ route('komunitas') }}" class="active">Komunitas</a>
                <details class="nav-dropdown">
                    <summary><i class="fa-solid fa-water" aria-hidden="true"></i> Jelajahi <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
                    <div class="nav-dropdown-menu">
                        <a href="{{ route('cerita') }}">Cerita &amp; Budaya</a>
                        <a href="{{ route('opini') }}">Opini</a>
                        <a href="{{ route('sosok') }}">Sosok</a>
                        <a href="{{ route('sudut-kota') }}">Sudut Kota</a>
                        <a href="{{ route('potensi') }}">Potensi</a>
                        <a href="{{ route('teknologi') }}">Teknologi</a>
                        <a href="{{ route('humor') }}">Humor</a>
                    </div>
                </details>
            </nav>

            <div class="account-actions">
                @auth
                    <details class="account-menu">
                        <summary aria-label="Menu akun {{ auth()->user()->name }}" title="Menu akun">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                            <span>{{ auth()->user()->name }}</span>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </summary>

                        <div class="account-dropdown">
                            <div class="account-dropdown-name">
                                {{ auth()->user()->email }}
                            </div>

                            @if (auth()->user()->role === 'reader')
                                <a href="{{ route('pembaca.profile') }}">
                                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                                    Profil
                                </a>
                                <a href="{{ route('pembaca.saved.index') }}">
                                    <i class="fa-regular fa-bookmark" aria-hidden="true"></i>
                                    Artikel Tersimpan
                                </a>
                            @elseif (auth()->user()->role === 'writer')
                                <a href="{{ route('penulis.dashboard') }}">
                                    <i class="fa-solid fa-pen-nib" aria-hidden="true"></i>
                                    Dasbor Penulis
                                </a>
                            @elseif (auth()->user()->role === 'editor')
                                @include('partials.editor-account-menu')
                            @elseif (auth()->user()->role === 'admin')
                                <a href="{{ route('admin.dashboard') }}">
                                    <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                                    Dasbor Admin
                                </a>
                                @include('partials.admin-reader-links')
                            @endif

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit">
                                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" aria-label="Masuk">
                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                        <span>Masuk</span>
                    </a>
                    <a class="account-register" href="{{ route('register') }}">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="hero-inner">
            <div>
                <div class="hero-badge"><i class="fa-solid fa-people-group"></i> Direktori Komunitas</div>
                <h1>Komunitas Banjarnegara</h1>
                <p>Wadah kolaborasi pegiat literasi, budaya, teknologi, UMKM, hingga relawan sosial di Kabupaten Banjarnegara.</p>
            </div>
            @auth
                @if(auth()->user()->role === 'writer')
                    <a href="{{ route('penulis.komunitas.index') }}" class="hero-cta"><i class="fa-solid fa-plus"></i> Ajukan Komunitas</a>
                @elseif(auth()->user()->role === 'editor')
                    <a href="{{ route('editor.komunitas.index') }}" class="hero-cta"><i class="fa-solid fa-sliders"></i> Kelola Komunitas</a>
                @elseif(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.komunitas.index') }}" class="hero-cta"><i class="fa-solid fa-sliders"></i> Kelola Komunitas</a>
                @endif
            @else
                <a href="{{ route('login') }}" class="hero-cta"><i class="fa-solid fa-right-to-bracket"></i> Masuk untuk Mengajukan</a>
            @endauth
        </div>
    </section>

    <main class="container">
        <form method="GET" action="{{ route('komunitas') }}" class="filter-bar">
            <input type="search" name="q" value="{{ $searchTerm }}" placeholder="Cari nama atau deskripsi komunitas..." maxlength="100">
            <select name="category">
                <option value="">Semua Bidang Komunitas</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="kecamatan">
                <option value="">Semua Kecamatan</option>
                @foreach($districts as $district)
                    <option value="{{ $district }}" @selected($kecamatan === $district)>{{ $district }}</option>
                @endforeach
            </select>
            <button type="submit" class="filter-btn"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
        </form>

        @if($communities->isEmpty())
            <div class="empty-state">
                <i class="fa-solid fa-people-group"></i>
                <h3>Belum ada komunitas yang ditampilkan</h3>
                <p>Belum ada komunitas yang sesuai filter atau disetujui oleh Editor/Admin. Penulis dapat mengajukan komunitas melalui menu Komunitas di dashboard.</p>
                @if($searchTerm !== '' || $category !== '' || $kecamatan !== '')
                    <a href="{{ route('komunitas') }}" class="filter-btn"><i class="fa-solid fa-rotate-left"></i> Reset Filter</a>
                @endif
            </div>
        @else
            <div class="grid">
                @foreach($communities as $item)
                    <article class="card">
                        <div class="card-head">
                            @if($item->logoUrl())
                                <img src="{{ $item->logoUrl() }}" alt="{{ $item->name }}" class="card-logo">
                            @else
                                <div class="card-avatar">{{ strtoupper(mb_substr($item->name, 0, 2)) }}</div>
                            @endif
                            <div>
                                <span class="card-cat">{{ $item->category }}</span>
                                <h3>{{ $item->name }}</h3>
                            </div>
                        </div>
                        <p class="card-desc">{{ $item->short_description }}</p>
                        <div class="card-meta">
                            @if($item->kecamatan)
                                <span><i class="fa-solid fa-location-dot"></i> {{ $item->kecamatan }}</span>
                            @endif
                            <span><i class="fa-regular fa-newspaper"></i> {{ $item->articles_count }} Artikel</span>
                            @if($item->creator)
                                <span><i class="fa-regular fa-user"></i> {{ $item->creator->name }}</span>
                            @endif
                        </div>
                        <a href="{{ route('komunitas.show', $item->slug) }}" class="card-link">
                            Lihat Profil Komunitas <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </article>
                @endforeach
            </div>

            <div style="margin-top: 28px;">
                {{ $communities->links() }}
            </div>
        @endif
    </main>

    <footer class="footer">
        &copy; {{ date('Y') }} {{ $siteSettings['site_name'] }}. Media Informasi &amp; Komunitas Banjarnegara.
    </footer>
</body>
</html>
