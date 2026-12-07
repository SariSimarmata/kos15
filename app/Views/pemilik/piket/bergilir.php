<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Jadwal piket bergilir otomatis per lantai.
 * Data dari Pemilik\Piket::bergilir() / bergilirPratinjau():
 *   $input   (tanggal_mulai, jumlah_hari, hari[], area[kelompok => teks])
 *   $rencana (null, atau jadwal/dilewati/kosong/tanggal dari PiketBergilir::susun)
 *   $errors  (daftar galat input)
 */
use App\Libraries\PiketBergilir;

$namaHari = static function (string $tgl): string {
    $t = new DateTimeImmutable($tgl);

    return PiketBergilir::NAMA_HARI[(int) $t->format('N')] . ', ' . tanggal_indonesia($tgl);
};

// Hidden input supaya tombol Simpan mengirim ulang input yang sama persis dengan pratinjau
$inputTersembunyi = static function (array $input): string {
    $html = csrf_field()
        . '<input type="hidden" name="tanggal_mulai" value="' . esc($input['tanggal_mulai'], 'attr') . '">'
        . '<input type="hidden" name="jumlah_hari" value="' . (int) $input['jumlah_hari'] . '">';
    foreach ($input['hari'] as $h) {
        $html .= '<input type="hidden" name="hari[]" value="' . (int) $h . '">';
    }
    foreach ($input['area'] as $k => $teks) {
        $html .= '<input type="hidden" name="area_' . esc($k, 'attr') . '" value="' . esc($teks, 'attr') . '">';
    }

    return $html;
};
?>
<div class="header-halaman">
    <a href="<?= site_url('pemilik/piket') ?>" class="teks-kecil">&larr; Kembali ke daftar</a>
    <h1 class="judul-halaman mt-2 mb-1">Jadwal Piket Bergilir</h1>
    <p class="mb-0">Sistem membagi area ke penghuni secara bergiliran menurut nomor kamar. Area lantai hanya untuk penghuni lantai itu,
        sedangkan kamar mandi lantai 1 dan dapur dibersihkan bergantian oleh semua penghuni.</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form action="<?= site_url('pemilik/piket/bergilir/pratinjau') ?>" method="post">
    <?= csrf_field() ?>
    <div class="card kartu-panel">
        <div class="row g-3">
            <div class="col-sm-6">
                <label for="tanggal_mulai" class="form-label">Mulai tanggal</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" required
                    value="<?= esc($input['tanggal_mulai']) ?>">
            </div>
            <div class="col-sm-6">
                <label for="jumlah_hari" class="form-label">Lama jadwal (hari)</label>
                <input type="number" id="jumlah_hari" name="jumlah_hari" class="form-control" min="1" max="<?= PiketBergilir::HARI_MAKS ?>" required
                    value="<?= (int) $input['jumlah_hari'] ?>">
                <div class="form-text">Contoh: 7 untuk satu minggu, maksimal <?= PiketBergilir::HARI_MAKS ?>.</div>
            </div>
        </div>

        <fieldset>
            <legend class="form-label">Hari piket</legend>
            <div class="d-flex flex-wrap gap-3">
                <?php foreach (PiketBergilir::NAMA_HARI as $n => $nama): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hari[]" value="<?= $n ?>" id="hari-<?= $n ?>"
                            <?= in_array($n, $input['hari'], true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="hari-<?= $n ?>"><?= $nama ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="row g-3">
            <?php foreach (PiketBergilir::KELOMPOK as $k => $label): ?>
                <div class="col-md-4">
                    <label for="area_<?= $k ?>" class="form-label">Area untuk <?= esc(mb_strtolower($label)) ?></label>
                    <textarea id="area_<?= $k ?>" name="area_<?= $k ?>" rows="3" class="form-control"
                        placeholder="Satu area per baris"><?= esc($input['area'][$k] ?? '') ?></textarea>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-text">Satu area per baris. Kosongkan kotak jika tidak ada area untuk kelompok itu.
            Area dan tanggal yang sudah punya jadwal tidak dibuat ulang.</div>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-3">
        <a href="<?= site_url('pemilik/piket') ?>" class="btn btn-outline-primary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-eye" aria-hidden="true"></i> Lihat Susunan</button>
    </div>
</form>

<?php if ($rencana !== null): ?>
    <div class="card kartu-panel mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h5 mb-0">Susunan jadwal (<?= count($rencana['jadwal']) ?> jadwal baru)</h2>
            <?php if ($rencana['jadwal'] !== []): ?>
                <form action="<?= site_url('pemilik/piket/bergilir/simpan') ?>" method="post"
                    onsubmit="return confirm('Simpan <?= count($rencana['jadwal']) ?> jadwal piket dan kirim notifikasi ke penghuni?');">
                    <?= $inputTersembunyi($input) ?>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2" aria-hidden="true"></i> Simpan Jadwal</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($rencana['tanggal'] === []): ?>
            <p class="mb-0 text-muted">Tidak ada tanggal yang cocok dengan hari piket yang dipilih.</p>
        <?php elseif ($rencana['jadwal'] === []): ?>
            <p class="mb-0 text-muted">Tidak ada jadwal baru. Semua area sudah terjadwal atau belum ada penghuni aktif.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="tabel-kos">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Area</th>
                            <th>Penghuni</th>
                            <th>Kamar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $sebelum = null; ?>
                        <?php foreach ($rencana['jadwal'] as $j): ?>
                            <tr>
                                <td class="text-nowrap"><?= $sebelum === $j['tanggal'] ? '' : esc($namaHari($j['tanggal'])) ?></td>
                                <td><?= esc($j['area']) ?></td>
                                <td><?= esc($j['nama']) ?></td>
                                <td><?= esc($j['nomor_kamar']) ?></td>
                            </tr>
                            <?php $sebelum = $j['tanggal']; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($rencana['dilewati'] !== []): ?>
            <p class="teks-kecil mb-0"><?= count($rencana['dilewati']) ?> area dan tanggal dilewati karena sudah punya jadwal.</p>
        <?php endif; ?>
        <?php if ($rencana['kosong'] !== []): ?>
            <?php $areaKosong = array_unique(array_column($rencana['kosong'], 'area')); ?>
            <div class="alert alert-warning mb-0" role="alert">
                Tidak ada penghuni aktif untuk area: <?= esc(implode(', ', $areaKosong)) ?>
                (<?= count($rencana['kosong']) ?> hari). Area ini tidak dijadwalkan.
            </div>
        <?php endif; ?>
        <p class="teks-kecil mb-0">Susunan dihitung ulang saat disimpan, jadi tetap aman bila ada jadwal baru di antaranya.</p>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
