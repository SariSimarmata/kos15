<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Detail aduan dan form ubah status untuk pemilik (Kartu 7).
 * Data dari Pemilik\Aduan::detail(): $aduan (lengkap dengan nama dan kamar), $berikut (status berikutnya atau null).
 */
use App\Libraries\AduanAturan;
?>
<div class="header-halaman">
    <a href="<?= site_url('pemilik/aduan') ?>" class="teks-kecil">&larr; Kembali ke daftar aduan</a>
    <h1 class="judul-halaman mt-2 mb-1">Detail Aduan</h1>
    <p class="mb-0">
        <?= esc(AduanAturan::JENIS[$aduan['jenis_aduan']] ?? $aduan['jenis_aduan']) ?>,
        dikirim <?= esc(tanggal_indonesia($aduan['tanggal_aduan'])) ?> oleh
        <?= esc($aduan['nama']) ?> (<?= $aduan['nomor_kamar'] !== null ? 'Kamar ' . esc($aduan['nomor_kamar']) : 'fasilitas umum' ?>).
    </p>
</div>

<div class="card kartu-panel">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="judul-panel mb-0">Aduan</h2>
        <span class="lencana <?= AduanAturan::LENCANA[$aduan['status_aduan']] ?? 'lencana-abu' ?>"><?= esc(AduanAturan::STATUS[$aduan['status_aduan']] ?? $aduan['status_aduan']) ?></span>
    </div>
    <div class="row g-3">
        <?php if (! empty($aduan['foto'])): ?>
            <div class="col-md-4">
                <a href="<?= site_url('pemilik/aduan/' . $aduan['id_aduan'] . '/foto') ?>" target="_blank" rel="noopener">
                    <img src="<?= site_url('pemilik/aduan/' . $aduan['id_aduan'] . '/foto') ?>" alt="Foto aduan" class="img-fluid rounded">
                </a>
            </div>
        <?php endif; ?>
        <div class="<?= ! empty($aduan['foto']) ? 'col-md-8' : 'col-12' ?>" style="white-space: pre-line;">
            <?php if (! empty($aduan['kategori'])): ?>
                <p class="teks-kecil text-muted mb-1"><?= esc(AduanAturan::SUBKATEGORI[$aduan['kategori']] ?? $aduan['kategori']) ?></p>
            <?php endif; ?>
            <?= esc($aduan['deskripsi']) ?>
        </div>
    </div>
    <?php if (! empty($aduan['tanggapan'])): ?>
        <hr>
        <p class="mb-1"><strong>Catatan pemilik</strong></p>
        <p class="mb-0" style="white-space: pre-line;"><?= esc($aduan['tanggapan']) ?></p>
    <?php endif; ?>
    <?php if (! empty($aduan['tanggal_selesai'])): ?>
        <p class="teks-kecil text-muted mt-2 mb-0">Selesai <?= esc(tanggal_indonesia($aduan['tanggal_selesai'])) ?></p>
    <?php endif; ?>
</div>

<?php if ($berikut === null): ?>
    <div class="alert alert-secondary mt-3">Aduan ini sudah selesai dan tidak bisa diubah lagi.</div>
<?php else: ?>
    <form action="<?= site_url('pemilik/aduan/' . $aduan['id_aduan'] . '/status') ?>" method="post" class="mt-3">
        <?= csrf_field() ?>
        <input type="hidden" name="status_aduan" value="<?= esc($berikut, 'attr') ?>">
        <div class="card kartu-panel">
            <h2 class="judul-panel">Ubah status menjadi <?= esc(mb_strtolower(AduanAturan::STATUS[$berikut])) ?></h2>
            <div>
                <label for="tanggapan" class="form-label">Catatan <?= $berikut === 'selesai' ? '(wajib)' : '(opsional)' ?></label>
                <textarea id="tanggapan" name="tanggapan" rows="4" maxlength="<?= AduanAturan::TANGGAPAN_MAKS ?>" class="form-control"
                    placeholder="Mis. akan dicek besok, menunggu sparepart"><?= esc(old('tanggapan', (string) ($aduan['tanggapan'] ?? ''))) ?></textarea>
                <div class="form-text">Penghuni menerima notifikasi saat status berubah. Status hanya bisa maju satu langkah.</div>
            </div>
        </div>
        <div class="d-flex gap-2 justify-content-end mt-3">
            <a href="<?= site_url('pemilik/aduan') ?>" class="btn btn-outline-primary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Status</button>
        </div>
    </form>
<?php endif; ?>
<?= $this->endSection() ?>
