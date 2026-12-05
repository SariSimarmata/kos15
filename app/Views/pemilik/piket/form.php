<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Form tambah dan ubah jadwal piket (Kartu 8).
 * Data dari Pemilik\Piket: $item (id_sewa, area, tanggal_piket), $sewa (sewa aktif), $ubah.
 */
use App\Libraries\PiketAturan;

$action = $ubah
    ? site_url('pemilik/piket/' . $item['id_piket'] . '/perbarui')
    : site_url('pemilik/piket/simpan');
$errors = (array) session('errors');
$idSewa = (string) old('id_sewa', $item['id_sewa']);
$area   = (string) old('area', $item['area']);
$tgl    = (string) old('tanggal_piket', $item['tanggal_piket']);
?>
<div class="header-halaman">
    <a href="<?= site_url('pemilik/piket') ?>" class="teks-kecil">&larr; Kembali ke daftar</a>
    <h1 class="judul-halaman mt-2 mb-1"><?= esc($judul) ?></h1>
    <p class="mb-0">Penghuni akan menerima notifikasi jadwal. Jadwal tidak bisa diubah setelah penghuni mengirim foto.</p>
</div>

<form action="<?= $action ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="card kartu-panel">
        <div>
            <label for="id_sewa" class="form-label">Penghuni</label>
            <select id="id_sewa" name="id_sewa" class="form-select <?= isset($errors['id_sewa']) ? 'is-invalid' : '' ?>">
                <option value="">Pilih penghuni</option>
                <?php foreach ($sewa as $s): ?>
                    <option value="<?= (int) $s['id_sewa'] ?>" <?= $idSewa === (string) $s['id_sewa'] ? 'selected' : '' ?>>
                        <?= esc($s['nama']) ?> (Kamar <?= esc($s['nomor_kamar']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['id_sewa'])): ?><div class="invalid-feedback d-block"><?= esc($errors['id_sewa']) ?></div><?php endif; ?>
            <?php if ($sewa === []): ?><div class="form-text">Belum ada penghuni dengan sewa aktif.</div><?php endif; ?>
        </div>
        <div>
            <label for="area" class="form-label">Area yang dibersihkan</label>
            <input type="text" id="area" name="area" value="<?= esc($area) ?>" maxlength="<?= PiketAturan::AREA_MAKS ?>"
                class="form-control <?= isset($errors['area']) ? 'is-invalid' : '' ?>" placeholder="Contoh: Dapur bersama">
            <?php if (isset($errors['area'])): ?><div class="invalid-feedback d-block"><?= esc($errors['area']) ?></div><?php endif; ?>
        </div>
        <div>
            <label for="tanggal_piket" class="form-label">Tanggal piket</label>
            <input type="date" id="tanggal_piket" name="tanggal_piket" value="<?= esc($tgl) ?>"
                class="form-control <?= isset($errors['tanggal_piket']) ? 'is-invalid' : '' ?>">
            <?php if (isset($errors['tanggal_piket'])): ?><div class="invalid-feedback d-block"><?= esc($errors['tanggal_piket']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-3">
        <a href="<?= site_url('pemilik/piket') ?>" class="btn btn-outline-primary">Batal</a>
        <button type="submit" class="btn btn-primary"><?= $ubah ? 'Simpan Perubahan' : 'Simpan Jadwal' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
