<?= $this->extend('layouts/penghuni') ?>

<?= $this->section('content') ?>
<?php
/*
 * Form aduan penghuni (Kartu 7).
 * Data dari Penghuni\Aduan::baru(): $kamar (id_kamar, nomor_kamar dari sewa aktif, atau null).
 * Foto wajib untuk kerusakan dan opsional untuk jenis lain. Server yang menegakkan aturan ini.
 */
use App\Libraries\AduanAturan;

$errors = (array) session('errors');
$jenis  = (string) old('jenis_aduan');
$sub    = (string) old('kategori');
$maksMb = AduanAturan::FOTO_MAKS_BYTE / 1024 / 1024;
?>
<div class="header-halaman">
    <a href="<?= site_url('penghuni/aduan/saya') ?>" class="teks-kecil">&larr; Kembali ke aduan saya</a>
    <h1 class="judul-halaman mt-2 mb-1">Buat Aduan</h1>
    <p class="mb-0">Sampaikan kerusakan, kebisingan, atau ketidaknyamanan kepada pemilik.</p>
</div>

<form action="<?= site_url('penghuni/aduan') ?>" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="card kartu-panel">
        <div>
            <label for="jenis_aduan" class="form-label">Jenis aduan</label>
            <select id="jenis_aduan" name="jenis_aduan" class="form-select <?= isset($errors['jenis_aduan']) ? 'is-invalid' : '' ?>">
                <option value="">Pilih jenis aduan</option>
                <?php foreach (AduanAturan::JENIS as $kunci => $label): ?>
                    <option value="<?= esc($kunci, 'attr') ?>" <?= $jenis === $kunci ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['jenis_aduan'])): ?><div class="invalid-feedback d-block"><?= esc($errors['jenis_aduan']) ?></div><?php endif; ?>
            <div class="form-text">Aduan kerusakan bisa dilihat semua penghuni tanpa namamu. Kebisingan dan ketidaknyamanan hanya dilihat pemilik dan kamu.</div>
        </div>
        <div>
            <label for="kategori" class="form-label">Jenis kerusakan <span class="text-muted">(hanya untuk aduan kerusakan)</span></label>
            <select id="kategori" name="kategori" class="form-select <?= isset($errors['kategori']) ? 'is-invalid' : '' ?>">
                <option value="">Pilih jenis kerusakan</option>
                <?php foreach (AduanAturan::SUBKATEGORI as $kunci => $label): ?>
                    <option value="<?= esc($kunci, 'attr') ?>" <?= $sub === $kunci ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['kategori'])): ?><div class="invalid-feedback d-block"><?= esc($errors['kategori']) ?></div><?php endif; ?>
            <?php if ($kamar !== null): ?>
                <div class="form-text">Aduan dicatat untuk kamar <?= esc($kamar['nomor_kamar']) ?>, kecuali kamu memilih fasilitas umum.</div>
            <?php endif; ?>
        </div>
        <div>
            <label for="deskripsi" class="form-label">Isi aduan</label>
            <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="<?= AduanAturan::DESKRIPSI_MAKS ?>"
                class="form-control <?= isset($errors['deskripsi']) ? 'is-invalid' : '' ?>"
                placeholder="Contoh: Keran kamar mandi bocor terus sejak kemarin, atau musik dari kamar sebelah terlalu keras tiap malam."><?= esc(old('deskripsi')) ?></textarea>
            <?php if (isset($errors['deskripsi'])): ?><div class="invalid-feedback d-block"><?= esc($errors['deskripsi']) ?></div><?php endif; ?>
        </div>
        <div>
            <label for="foto" class="form-label">Foto <span class="text-muted">(wajib untuk kerusakan, boleh kosong untuk jenis lain)</span></label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['foto'])): ?><div class="invalid-feedback d-block"><?= esc($errors['foto']) ?></div><?php endif; ?>
            <div class="form-text">JPG, PNG, atau WebP, maksimal <?= $maksMb ?> MB.</div>
        </div>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-3">
        <a href="<?= site_url('penghuni/aduan/saya') ?>" class="btn btn-outline-primary">Batal</a>
        <button type="submit" class="btn btn-primary">Kirim Aduan</button>
    </div>
</form>
<?= $this->endSection() ?>
