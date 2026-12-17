<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $community->name }} | Komunitas {{ $siteSettings['site_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; color: #0b3954; background: #f3f9fc; min-height: 100vh; display: flex; flex-direction: column; }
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

        .hero-strip { padding: 28px 5%; background: linear-gradient(135deg, #063f60 0%, #0a638d 60%, #08add5 100%); color: #fff; }
        .hero-strip-inner { max-width: 1120px; margin: 0 auto; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #d5eef8; }
        .breadcrumb a:hover { color: #fff; text-decoration: underline; }
        .back-btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 999px; background: rgba(255,255,255,.16); color: #fff; font-size: 13px; font-weight: 600; transition: .2s; }
        .back-btn:hover { background: rgba(255,255,255,.26); }

        .wrap { width: 100%; max-width: 1120px; margin: 28px auto 60px; padding: 0 5%; flex: 1; }
        .profile-card { background: #fff; border: 1px solid #dfedf4; border-radius: 24px; padding: 32px; box-shadow: 0 12px 32px rgba(7,63,94,.06); }
        .head { display: flex; flex-wrap: wrap; align-items: center; gap: 20px; padding-bottom: 24px; border-bottom: 1px solid #ebf4f8; }
        .logo { width: 84px; height: 84px; border-radius: 20px; object-fit: cover; border: 1px solid #dfedf4; }
        .avatar { width: 84px; height: 84px; border-radius: 20px; background: linear-gradient(135deg, #063f60, #08add5); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; }
        .badge { display: inline-block; padding: 5px 12px; border-radius: 999px; background: #e8f7fc; color: #088eb0; font-size: 12px; font-weight: 700; margin-bottom: 8px; }
        h1 { font-family: 'Playfair Display', serif; font-size: 32px; color: #063f60; margin-bottom: 6px; }
        .meta { display: flex; flex-wrap: wrap; gap: 16px; color: #648090; font-size: 13px; }
        .section { margin-top: 24px; }
        .section h2 { font-size: 16px; color: #063f60; margin-bottom: 10px; }
        .desc { color: #365668; font-size: 15px; line-height: 1.8; white-space: pre-line; }
        .actions { margin-top: 26px; display: flex; flex-wrap: wrap; gap: 12px; }
        .btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 12px; background: #08add5; color: #fff; font-size: 14px; font-weight: 700; }
        .btn-outline { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 12px; border: 1px solid #cde2ec; background: #f8fbfd; color: #063f60; font-size: 14px; font-weight: 600; }

        .articles-section { margin-top: 32px; }
        .articles-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; }
        .articles-head h2 { font-family: 'Playfair Display', serif; font-size: 24px; color: #063f60; }
        .articles-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .a-card { background: #fff; border: 1px solid #dfedf4; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 8px 22px rgba(7,63,94,.04); transition: .2s; }
        .a-card:hover { transform: translateY(-2px); border-color: #9adff0; }
        .a-thumb { width: 100%; height: 170px; object-fit: cover; background: #e8f5fa; }
        .a-body { padding: 18px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
        .a-cat { font-size: 11px; font-weight: 700; color: #088eb0; text-transform: uppercase; letter-spacing: .5px; }
        .a-body h3 { font-size: 17px; color: #063f60; line-height: 1.35; }
        .a-body p { font-size: 13px; color: #5b7888; line-height: 1.6; flex: 1; }
        .a-meta { font-size: 12px; color: #7893a2; display: flex; gap: 14px; padding-top: 10px; border-top: 1px solid #edf5f9; }
        .a-empty { background: #fff; border: 1px dashed #c8dfeb; border-radius: 18px; padding: 36px 20px; text-align: center; color: #647f8e; font-size: 14px; }

        .footer { background: #063f60; color: #d5e7f1; text-align: center; padding: 24px 5%; font-size: 13px; }

        @media (max-width: 980px) { .main-nav { display: none; } .articles-grid { grid-template-columns: 1fr; } }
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

    <div class="hero-strip">
        <div class="hero-strip-inner">
            <div class="breadcrumb">
                <a href="{{ route('home') }}">Beranda</a>
                <i class="fa-solid fa-chevron-right" style="font-size:10px;"></i>
                <a href="{{ route('komunitas') }}">Komunitas</a>
                <i class="fa-solid fa-chevron-right" style="font-size:10px;"></i>
                <span>{{ $community->name }}</span>
            </div>
            <a href="{{ route('komunitas') }}" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Semua Komunitas</a>
        </div>
    </div>

    <main class="wrap">
        <section class="profile-card">
            <div class="head">
                @if($community->logoUrl())
                    <img src="{{ $community->logoUrl() }}" alt="{{ $community->name }}" class="logo">
                @else
                    <div class="avatar">{{ strtoupper(mb_substr($community->name, 0, 2)) }}</div>
                @endif
                <div>
                    <span class="badge">{{ $community->category }}</span>
                    <h1>{{ $community->name }}</h1>
                    <div class="meta">
                        @if($community->kecamatan)
                            <span><i class="fa-solid fa-location-dot"></i> {{ $community->kecamatan }}</span>
                        @endif
                        @if($community->creator)
                            <span><i class="fa-regular fa-user"></i> Pengelola: {{ $community->creator->name }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="section">
                <h2>Ringkasan</h2>
                <p class="desc">{{ $community->short_description }}</p>
            </div>

            <div class="section">
                <h2>Tentang Komunitas</h2>
                <p class="desc">{{ $community->description }}</p>
            </div>

            @if($community->contact_info || $community->external_link)
                <div class="actions">
                    @if($community->external_link)
                        <a href="{{ $community->external_link }}" target="_blank" rel="noopener noreferrer" class="btn-primary">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i> Kunjungi Tautan / Gabung
                        </a>
                    @endif
                    @if($community->contact_info)
                        <span class="btn-outline"><i class="fa-solid fa-address-book"></i> Kontak: {{ $community->contact_info }}</span>
                    @endif
                </div>
            @endif
        </section>

        <section class="articles-section">
            <div class="articles-head">
                <h2>Artikel &amp; Artikel dari {{ $community->name }}</h2>
                @auth
                    @if(auth()->user()->role === 'writer')
                        <a href="{{ route('penulis.artikel.create', ['community_id' => $community->id, 'category' => 'Komunitas']) }}" class="btn-primary">
                            <i class="fa-solid fa-pen-to-square"></i> Tulis Artikel di Komunitas Ini
                        </a>
                    @elseif(auth()->user()->role === 'editor')
                        <a href="{{ route('editor.articles.create', ['community_id' => $community->id, 'category' => 'Komunitas']) }}" class="btn-primary">
                            <i class="fa-solid fa-pen-to-square"></i> Tulis Artikel di Komunitas Ini
                        </a>
                    @endif
                @endauth
            </div>

            @if($communityArticles->isEmpty())
                <div class="a-empty">
                    Belum ada artikel atau artikel yang diterbitkan untuk komunitas ini.
                </div>
            @else
                <div class="articles-grid">
                    @foreach($communityArticles as $article)
                        <a href="{{ route('articles.show', $article->slug) }}" class="a-card">
                            @if($article->cover_image_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($article->cover_image_path) }}" alt="{{ $article->title }}" class="a-thumb">
                            @endif
                            <div class="a-body">
                                <span class="a-cat">{{ $article->category }}</span>
                                <h3>{{ $article->title }}</h3>
                                <p>{{ $article->summary }}</p>
                                <div class="a-meta">
                                    <span><i class="fa-regular fa-user"></i> {{ $article->author_name }}</span>
                                    <span><i class="fa-regular fa-calendar"></i> {{ optional($article->published_at ?? $article->created_at)->translatedFormat('d M Y') }}</span>
                                    <span><i class="fa-regular fa-heart"></i> {{ $article->likes_count }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div style="margin-top: 22px;">
                    {{ $communityArticles->links() }}
                </div>
            @endif
        </section>
    </main>

    <footer class="footer">
        &copy; {{ date('Y') }} {{ $siteSettings['site_name'] }}. Media Informasi &amp; Komunitas Banjarnegara.
    </footer>
</body>
</html>
