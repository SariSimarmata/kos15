<?= $this->extend('layouts/penghuni') ?>

<?= $this->section('content') ?>
<?php
/*
 * Form aduan (kerusakan, kebisingan, kekhawatiran, lainnya). Data dari Penghuni\Kerusakan::baru(): $kamar (dari sewa aktif, atau null).
 * Kamar hanya ditampilkan, tidak ada isian kamar di form: server mengambilnya dari sewa aktif.
 */
use App\Models\LaporanKerusakanModel;

$errors = (array) session('errors');
?>
<div class="header-halaman">
    <a href="<?= site_url('penghuni/kerusakan') ?>" class="teks-kecil">&larr; Kembali ke aduan</a>
    <h1 class="judul-halaman mt-2 mb-1">Buat Aduan</h1>
    <p class="mb-0">Sampaikan kerusakan, kebisingan, kekhawatiran, atau hal lain kepada pemilik.</p>
</div>

<?php if ($kamar === null): ?>
    <div class="banner-info">Aduan hanya bisa dibuat oleh penghuni dengan sewa aktif. Hubungi pemilik bila ini keliru.</div>
<?php else: ?>
    <form action="<?= site_url('penghuni/kerusakan/simpan') ?>" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="card kartu-panel">
            <div>
                <label for="kamar" class="form-label">Kamar</label>
                <input type="text" id="kamar" class="form-control" value="Kamar <?= esc($kamar['nomor_kamar'], 'attr') ?>" disabled>
                <div class="form-text">Diambil otomatis dari sewa aktifmu.</div>
            </div>
            <div>
                <label for="kategori" class="form-label">Kategori</label>
                <select id="kategori" name="kategori" class="form-select <?= isset($errors['kategori']) ? 'is-invalid' : '' ?>">
                    <option value="">Pilih kategori</option>
                    <?php foreach (LaporanKerusakanModel::KATEGORI as $kunci => $label): ?>
                        <option value="<?= esc($kunci, 'attr') ?>" <?= old('kategori') === $kunci ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['kategori'])): ?><div class="invalid-feedback d-block"><?= esc($errors['kategori']) ?></div><?php endif; ?>
                <div class="form-text">Aduan kerusakan bisa dilihat semua penghuni tanpa namamu. Kebisingan, kekhawatiran, dan lainnya hanya dilihat pemilik dan kamu.</div>
            </div>
            <div>
                <label for="deskripsi" class="form-label">Isi aduan</label>
                <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="<?= LaporanKerusakanModel::DESKRIPSI_MAKS ?>"
                    class="form-control <?= isset($errors['deskripsi']) ? 'is-invalid' : '' ?>"
                    placeholder="Contoh: Keran kamar mandi bocor terus sejak kemarin, atau musik dari kamar sebelah terlalu keras tiap malam."><?= esc(old('deskripsi')) ?></textarea>
                <?php if (isset($errors['deskripsi'])): ?><div class="invalid-feedback d-block"><?= esc($errors['deskripsi']) ?></div><?php endif; ?>
                <div class="form-text">Minimal <?= LaporanKerusakanModel::DESKRIPSI_MIN ?> karakter.</div>
            </div>
            <div>
                <label for="foto" class="form-label">Foto (opsional)</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                    class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>">
                <?php if (isset($errors['foto'])): ?><div class="invalid-feedback d-block"><?= esc($errors['foto']) ?></div><?php endif; ?>
                <div class="form-text"><?= esc(LaporanKerusakanModel::FOTO_LABEL) ?>. Pilih ulang fotonya bila formulir gagal dikirim.</div>
            </div>
        </div>
        <div class="d-flex gap-2 justify-content-end mt-3">
            <a href="<?= site_url('penghuni/kerusakan') ?>" class="btn btn-outline-primary">Batal</a>
            <button type="submit" class="btn btn-primary">Kirim Aduan</button>
        </div>
    </form>
<?php endif; ?>
<?= $this->endSection() ?>
