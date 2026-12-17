<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Komunitas | {{ $siteSettings['site_name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @include('penulis.partials.shell-style')
    @include('partials.site-theme-styles')
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        .komunitas-grid { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 22px; align-items: start; }
        .k-card { min-width: 0; background: #fff; border: 1px solid #dfedf4; border-radius: 20px; padding: 24px; box-shadow: 0 10px 26px rgba(7,63,94,.04); overflow: hidden; }
        .k-card h2 { font-size: 18px; color: #063f60; margin-bottom: 6px; }
        .k-sub { font-size: 13px; color: #6c8594; margin-bottom: 18px; line-height: 1.5; }
        .k-field { margin-bottom: 14px; min-width: 0; }
        .k-field label { display: block; font-size: 12px; font-weight: 700; color: #164863; margin-bottom: 6px; }
        .k-field input, .k-field select, .k-field textarea { width: 100%; max-width: 100%; display: block; padding: 10px 12px; border: 1px solid #d3e4ee; border-radius: 10px; font-family: inherit; font-size: 13px; color: #0b3954; background: #f8fbfd; outline: none; }
        .k-field input:focus, .k-field select:focus, .k-field textarea:focus { border-color: #08add5; background: #fff; }
        .k-field textarea { min-height: 92px; resize: vertical; }
        .k-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }
        .k-custom-wrap { margin-top: 8px; display: none; }
        .k-custom-wrap.show { display: block; }
        .k-btn { width: 100%; height: 44px; border: none; border-radius: 12px; background: #08add5; color: #fff; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .k-alert { padding: 12px 14px; border-radius: 12px; font-size: 13px; margin-bottom: 16px; }
        .k-alert-success { background: #eafaf1; border: 1px solid #b8ebd0; color: #187942; }
        .k-alert-error { background: #fff1f1; border: 1px solid #f7cccc; color: #b93829; }
        .k-list { display: grid; gap: 14px; }
        .k-item { border: 1px solid #e1eff5; border-radius: 14px; padding: 16px; background: #fbfdfe; }
        .k-item-top { display: flex; justify-content: space-between; align-items: start; gap: 10px; margin-bottom: 6px; }
        .k-item h3 { font-size: 15px; color: #063f60; }
        .k-badge { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .k-badge.pending { background: #fff6e5; color: #b26a00; }
        .k-badge.approved { background: #e8f8ef; color: #187942; }
        .k-badge.rejected { background: #fdecec; color: #b93829; }
        .k-meta { font-size: 12px; color: #6c8594; margin-bottom: 8px; }
        .k-reason { margin-top: 8px; padding: 8px 10px; border-radius: 8px; background: #fff1f1; color: #b93829; font-size: 12px; }
        .k-del { margin-top: 10px; padding: 6px 12px; border: 1px solid #f1c6c6; border-radius: 8px; background: #fff5f5 !important; color: #b93829; font-size: 12px; font-weight: 600; cursor: pointer; }
        @media (max-width: 980px) { .komunitas-grid, .k-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
@include('penulis.partials.sidebar')
<main class="main">
    @include('penulis.partials.topbar', ['pageTitle' => 'Komunitas'])
    <div class="page-content" style="padding: 26px 32px 48px;">
            @if(session('success'))
                <div class="k-alert k-alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="k-alert k-alert-error">{{ $errors->first() }}</div>
            @endif

            <div class="komunitas-grid">
                <section class="k-card">
                    <h2>Ajukan Komunitas Baru</h2>
                    <p class="k-sub">Daftarkan komunitas di Banjarnegara agar tampil di menu Komunitas setelah disetujui Editor/Admin.</p>

                    <form method="POST" action="{{ route('penulis.komunitas.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="k-field">
                            <label for="name">Nama Komunitas *</label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Contoh: Komunitas Literasi Serayu">
                        </div>
                        <div class="k-row">
                            <div class="k-field">
                                <label for="category">Bidang Komunitas *</label>
                                <select id="category" name="category" required>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                                    @endforeach
                                </select>
                                <div id="customCategoryWrap" class="k-custom-wrap {{ old('category') === 'Lainnya' ? 'show' : '' }}">
                                    <input type="text" id="custom_category" name="custom_category" value="{{ old('custom_category') }}" maxlength="80" placeholder="Tulis bidang komunitas...">
                                </div>
                            </div>
                            <div class="k-field">
                                <label for="kecamatan">Kecamatan</label>
                                <select id="kecamatan" name="kecamatan">
                                    <option value="">-- Pilih Kecamatan (Opsional) --</option>
                                    <option value="__custom__" @selected(old('kecamatan') === '__custom__')>Lintas Kecamatan / Umum (Isi Sendiri)</option>
                                    @foreach($districts as $district)
                                        <option value="{{ $district }}" @selected(old('kecamatan') === $district)>{{ $district }}</option>
                                    @endforeach
                                </select>
                                <div id="customKecamatanWrap" class="k-custom-wrap {{ old('kecamatan') === '__custom__' ? 'show' : '' }}">
                                    <input type="text" id="custom_kecamatan" name="custom_kecamatan" value="{{ old('custom_kecamatan') }}" maxlength="100" placeholder="Contoh: Lintas Kecamatan / Banjarnegara & Sekitarnya">
                                </div>
                            </div>
                        </div>
                        <div class="k-field">
                            <label for="short_description">Ringkasan Singkat *</label>
                            <input type="text" id="short_description" name="short_description" value="{{ old('short_description') }}" required maxlength="280" placeholder="Satu kalimat tentang fokus kegiatan komunitas...">
                        </div>
                        <div class="k-field">
                            <label for="description">Deskripsi Lengkap *</label>
                            <textarea id="description" name="description" required maxlength="5000" placeholder="Jelaskan visi, kegiatan rutin, dan cara bergabung...">{{ old('description') }}</textarea>
                        </div>
                        <div class="k-row">
                            <div class="k-field">
                                <label for="contact_info">Kontak (WA / IG / Email)</label>
                                <input type="text" id="contact_info" name="contact_info" value="{{ old('contact_info') }}" maxlength="150" placeholder="08xx / @akun">
                            </div>
                            <div class="k-field">
                                <label for="external_link">Tautan Grup / Website</label>
                                <input type="url" id="external_link" name="external_link" value="{{ old('external_link') }}" maxlength="255" placeholder="https://...">
                            </div>
                        </div>
                        <div class="k-field">
                            <label for="logo">Logo Komunitas (Opsional, maks. 2MB)</label>
                            <input type="file" id="logo" name="logo" accept="image/*">
                        </div>
                        <button type="submit" class="k-btn"><i class="fa-solid fa-paper-plane"></i> Kirim Pengajuan Komunitas</button>
                    </form>
                </section>

                <section class="k-card">
                    <h2>Komunitas Saya ({{ $communities->count() }})</h2>
                    <p class="k-sub">Pantau status persetujuan komunitas yang pernah Anda ajukan.</p>

                    @if($communities->isEmpty())
                        <p style="font-size:13px;color:#6c8594;">Belum ada pengajuan komunitas.</p>
                    @else
                        <div class="k-list">
                            @foreach($communities as $item)
                                <div class="k-item">
                                    <div class="k-item-top">
                                        <h3>{{ $item->name }}</h3>
                                        <span class="k-badge {{ $item->status }}">
                                            {{ \App\Models\Community::STATUS_LABELS[$item->status] ?? $item->status }}
                                        </span>
                                    </div>
                                    <div class="k-meta">
                                        {{ $item->category }}@if($item->kecamatan) · {{ $item->kecamatan }}@endif
                                    </div>
                                    <p style="font-size:13px;color:#4a6778;">{{ $item->short_description }}</p>
                                    @if($item->status === 'rejected' && $item->rejection_reason)
                                        <div class="k-reason"><strong>Alasan ditolak:</strong> {{ $item->rejection_reason }}</div>
                                    @endif
                                    @if($item->status === 'approved')
                                        <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                                            <a href="{{ route('komunitas.show', $item->slug) }}" target="_blank" style="font-size:12px;font-weight:700;color:#0891b2;">
                                                Lihat di Website <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                            <a href="{{ route('penulis.artikel.create', ['community_id' => $item->id, 'category' => 'Komunitas']) }}" style="font-size:12px;font-weight:700;color:#063f60;background:#e6f6fb;padding:6px 12px;border-radius:8px;text-decoration:none;">
                                                <i class="fa-solid fa-pen-to-square"></i> Tulis Artikel Komunitas
                                            </a>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('penulis.komunitas.destroy', $item) }}" onsubmit="return confirm('Hapus pengajuan komunitas ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="k-del">Hapus Pengajuan</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
    </div>
</main>
@include('penulis.partials.shell-script')
<script>
    (function () {
        const categorySelect = document.getElementById('category');
        const customCategoryWrap = document.getElementById('customCategoryWrap');
        const customCategoryInput = document.getElementById('custom_category');

        const kecamatanSelect = document.getElementById('kecamatan');
        const customKecamatanWrap = document.getElementById('customKecamatanWrap');
        const customKecamatanInput = document.getElementById('custom_kecamatan');

        function syncCategory() {
            const isOther = categorySelect && categorySelect.value === 'Lainnya';
            customCategoryWrap.classList.toggle('show', isOther);
            customCategoryInput.required = isOther;
        }

        function syncKecamatan() {
            const isCustom = kecamatanSelect && kecamatanSelect.value === '__custom__';
            customKecamatanWrap.classList.toggle('show', isCustom);
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', syncCategory);
            syncCategory();
        }

        if (kecamatanSelect) {
            kecamatanSelect.addEventListener('change', syncKecamatan);
            syncKecamatan();
        }
    })();
</script>
</body>
</html>
