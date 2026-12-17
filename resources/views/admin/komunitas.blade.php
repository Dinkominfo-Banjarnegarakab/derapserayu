@php
    $isAdmin = auth()->user()->role === 'admin';
    $routePrefix = $isAdmin ? 'admin.komunitas' : 'editor.komunitas';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Komunitas | {{ $siteSettings['site_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @include('editor.partials.sidebar-styles')
    @include('editor.partials.topbar-styles')
    @include('partials.site-theme-styles')
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #f2f7fa; color: #073f5e; margin: 0; }
        .main-content { margin-left: 260px; min-height: 100vh; display: flex; flex-direction: column; }
        .page-body { padding: 26px 32px 48px; }
        .stats-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
        .stat-box { background: #fff; border: 1px solid #dfedf4; border-radius: 16px; padding: 18px 20px; }
        .stat-box small { font-size: 12px; color: #6c8594; display: block; margin-bottom: 4px; }
        .stat-box strong { font-size: 26px; color: #063f60; }
        .layout-grid { display: grid; grid-template-columns: 1.25fr 0.9fr; gap: 22px; align-items: start; }
        .panel { background: #fff; border: 1px solid #dfedf4; border-radius: 18px; padding: 22px; }
        .panel h2 { font-size: 18px; color: #063f60; margin-bottom: 14px; }
        .tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .tab { padding: 7px 14px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #eef6fa; color: #2b5469; text-decoration: none; }
        .tab.active { background: #08add5; color: #fff; }
        .item { border: 1px solid #e1eff5; border-radius: 14px; padding: 16px; margin-bottom: 12px; background: #fbfdfe; }
        .item-head { display: flex; justify-content: space-between; align-items: start; gap: 10px; margin-bottom: 6px; }
        .badge { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge.pending { background: #fff6e5; color: #b26a00; }
        .badge.approved { background: #e8f8ef; color: #187942; }
        .badge.rejected { background: #fdecec; color: #b93829; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; align-items: center; }
        .btn-ok { padding: 7px 14px; border: none; border-radius: 8px; background: #198754 !important; color: #fff; font-size: 12px; font-weight: 700; cursor: pointer; }
        .btn-no { padding: 7px 14px; border: 1px solid #f0bebe; border-radius: 8px; background: #fff2f2 !important; color: #b93829; font-size: 12px; font-weight: 700; cursor: pointer; }
        .field { margin-bottom: 12px; }
        .field label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; }
        .field input, .field select, .field textarea { width: 100%; padding: 9px 11px; border: 1px solid #d3e4ee; border-radius: 10px; font-family: inherit; font-size: 13px; }
        .btn-submit { width: 100%; height: 42px; border: none; border-radius: 10px; background: #08add5; color: #fff; font-weight: 700; cursor: pointer; }
        .alert-ok { background: #eafaf1; border: 1px solid #b8ebd0; color: #187942; padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; font-size: 13px; }
        @media (max-width: 950px) { .main-content { margin-left: 0; } .stats-row, .layout-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
@include('editor.partials.sidebar')

<div class="main-content">
    @include('editor.partials.topbar', ['pageTitle' => 'Kelola Komunitas'])
    <div class="page-body">
        @if(session('success'))
            <div class="alert-ok"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        <div class="stats-row">
            <div class="stat-box"><small>Menunggu Tinjauan</small><strong>{{ $pendingCount }}</strong></div>
            <div class="stat-box"><small>Komunitas Tayang</small><strong>{{ $approvedCount }}</strong></div>
            <div class="stat-box"><small>Ditolak</small><strong>{{ $rejectedCount }}</strong></div>
        </div>

        <div class="layout-grid">
            <section class="panel">
                <h2>Daftar Pengajuan &amp; Komunitas</h2>
                <div class="tabs">
                    <a href="{{ route($routePrefix.'.index', ['status' => 'all']) }}" class="tab {{ $status === 'all' ? 'active' : '' }}">Semua</a>
                    <a href="{{ route($routePrefix.'.index', ['status' => 'pending']) }}" class="tab {{ $status === 'pending' ? 'active' : '' }}">Menunggu ({{ $pendingCount }})</a>
                    <a href="{{ route($routePrefix.'.index', ['status' => 'approved']) }}" class="tab {{ $status === 'approved' ? 'active' : '' }}">Disetujui ({{ $approvedCount }})</a>
                    <a href="{{ route($routePrefix.'.index', ['status' => 'rejected']) }}" class="tab {{ $status === 'rejected' ? 'active' : '' }}">Ditolak ({{ $rejectedCount }})</a>
                </div>

                @forelse($communities as $item)
                    <div class="item">
                        <div class="item-head">
                            <div>
                                <strong>{{ $item->name }}</strong>
                                <div style="font-size:12px;color:#6c8594;margin-top:2px;">
                                    {{ $item->category }}@if($item->kecamatan) · {{ $item->kecamatan }}@endif
                                    @if($item->creator) · Diajukan oleh {{ $item->creator->name }}@endif
                                </div>
                            </div>
                            <span class="badge {{ $item->status }}">{{ \App\Models\Community::STATUS_LABELS[$item->status] ?? $item->status }}</span>
                        </div>
                        <p style="font-size:13px;color:#4a6778;">{{ $item->short_description }}</p>
                        @if($item->rejection_reason)
                            <p style="font-size:12px;color:#b93829;margin-top:6px;"><strong>Alasan ditolak:</strong> {{ $item->rejection_reason }}</p>
                        @endif
                        <div class="actions">
                            @if($item->status !== 'approved')
                                <form method="POST" action="{{ route($routePrefix.'.approve', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-ok"><i class="fa-solid fa-check"></i> Setujui &amp; Tayangkan</button>
                                </form>
                            @else
                                <a href="{{ route('komunitas.show', $item->slug) }}" target="_blank" style="font-size:12px;font-weight:700;color:#0891b2;">Lihat Halaman <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                            @endif

                            @if($item->status !== 'rejected')
                                <form method="POST" action="{{ route($routePrefix.'.reject', $item) }}" style="display:flex;gap:6px;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="rejection_reason" required placeholder="Alasan penolakan..." style="padding:6px 10px;border:1px solid #e2c5c5;border-radius:8px;font-size:12px;">
                                    <button type="submit" class="btn-no">Tolak</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route($routePrefix.'.destroy', $item) }}" onsubmit="return confirm('Hapus komunitas ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-no">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p style="font-size:13px;color:#6c8594;">Belum ada data komunitas untuk filter ini.</p>
                @endforelse
            </section>

            <section class="panel">
                <h2>Tambah Komunitas Langsung</h2>
                <form method="POST" action="{{ route($routePrefix.'.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field"><label>Nama Komunitas *</label><input type="text" name="name" required maxlength="150"></div>
                    <div class="field">
                        <label>Bidang *</label>
                        <select name="category" id="adminCategory" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="custom_category" id="adminCustomCategory" maxlength="80" placeholder="Tulis bidang komunitas..." style="display:none;margin-top:8px;">
                    </div>
                    <div class="field">
                        <label>Kecamatan</label>
                        <select name="kecamatan" id="adminKecamatan">
                            <option value="">-- Pilih Kecamatan (Opsional) --</option>
                            <option value="__custom__">Lintas Kecamatan / Umum (Isi Sendiri)</option>
                            @foreach($districts as $district)
                                <option value="{{ $district }}">{{ $district }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="custom_kecamatan" id="adminCustomKecamatan" maxlength="100" placeholder="Contoh: Lintas Kecamatan / Dieng & Sekitarnya" style="display:none;margin-top:8px;">
                    </div>
                    <div class="field"><label>Ringkasan Singkat *</label><input type="text" name="short_description" required maxlength="280"></div>
                    <div class="field"><label>Deskripsi Lengkap *</label><textarea name="description" rows="4" required maxlength="5000"></textarea></div>
                    <div class="field"><label>Kontak</label><input type="text" name="contact_info" maxlength="150"></div>
                    <div class="field"><label>Tautan Grup / Website</label><input type="url" name="external_link" maxlength="255"></div>
                    <div class="field"><label>Logo (Opsional)</label><input type="file" name="logo" accept="image/*"></div>
                    <button type="submit" class="btn-submit"><i class="fa-solid fa-plus"></i> Tambah &amp; Tayangkan</button>
                </form>
            </section>
        </div>
    </div>
</div>
<script>
    (function () {
        const cat = document.getElementById('adminCategory');
        const customCat = document.getElementById('adminCustomCategory');
        const kec = document.getElementById('adminKecamatan');
        const customKec = document.getElementById('adminCustomKecamatan');

        if (cat && customCat) {
            cat.addEventListener('change', () => {
                const show = cat.value === 'Lainnya';
                customCat.style.display = show ? 'block' : 'none';
                customCat.required = show;
            });
        }
        if (kec && customKec) {
            kec.addEventListener('change', () => {
                customKec.style.display = kec.value === '__custom__' ? 'block' : 'none';
            });
        }
    })();
</script>
</body>
</html>
