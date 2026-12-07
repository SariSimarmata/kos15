<?= $this->extend('layouts/penghuni') ?>

<?= $this->section('content') ?>
<?php
/*
 * Pengunjung menginap untuk penghuni (KF-26).
 * Data dari Penghuni\Pengunjung::index(): $daftar, $sewa (sewa aktif), $kuota[id_sewa][ini|depan],
 * $batas (malam per minggu), $tarif (per malam), $hariIni.
 */
use App\Libraries\PengunjungAturan;

$errors  = (array) session('errors');
$besok   = (new DateTimeImmutable($hariIni))->modify('+1 day')->format('Y-m-d');
$minimal = (new DateTimeImmutable($hariIni))->modify('-' . PengunjungAturan::MUNDUR_HARI . ' day')->format('Y-m-d');
$maks    = (new DateTimeImmutable($hariIni))->modify('+' . PengunjungAturan::HARI_KE_DEPAN . ' days')->format('Y-m-d');
$galat   = static fn (string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . esc($errors[$k]) . '</div>' : '';
$kelas   = static fn (string $k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Pengunjung Menginap</h1>
    <p class="mb-0">Daftarkan tamu yang menginap di kamarmu sebelum atau saat tamu datang.
        Biayanya <?= esc(rupiah($tarif)) ?> per malam dan masuk tagihan listrik dan air bulan tamu pulang.</p>
</div>

<?php if ($sewa === []): ?>
    <div class="card kartu-panel">
        <div class="kosong-panel">
            <i class="bi bi-door-open" aria-hidden="true"></i>
            <p class="mb-0">Kamu belum punya sewa aktif, jadi belum bisa mendaftarkan tamu.</p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 mb-3">
        <?php foreach ($sewa as $s): ?>
            <?php $q = $kuota[$s['id_sewa']]; ?>
            <div class="col-sm-6">
                <div class="kartu-statistik">
                    <div class="label">Malam tamu minggu ini<?= count($sewa) > 1 ? ' (kamar ' . esc($s['nomor_kamar']) . ')' : '' ?></div>
                    <div class="angka"><?= (int) $q['ini'] ?> / <?= (int) $batas ?></div>
                    <div class="catatan">Minggu depan: <?= (int) $q['depan'] ?> / <?= (int) $batas ?> malam. Minggu dihitung Senin sampai Minggu.</div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <form action="<?= site_url('penghuni/pengunjung') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="card kartu-panel">
            <h2 class="judul-panel mb-0">Daftarkan tamu</h2>
            <?php if (isset($errors['tanggal'])): ?>
                <div class="alert alert-danger py-2 mb-0" role="alert"><?= esc($errors['tanggal']) ?></div>
            <?php endif; ?>

            <?php if (count($sewa) > 1): ?>
                <div>
                    <label for="id_sewa" class="form-label">Kamar</label>
                    <select id="id_sewa" name="id_sewa" class="form-select">
                        <?php foreach ($sewa as $s): ?>
                            <option value="<?= (int) $s['id_sewa'] ?>" <?= (string) old('id_sewa') === (string) $s['id_sewa'] ? 'selected' : '' ?>>
                                Kamar <?= esc($s['nomor_kamar']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="id_sewa" value="<?= (int) $sewa[0]['id_sewa'] ?>">
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_pengunjung" class="form-label">Nama tamu</label>
                    <input type="text" id="nama_pengunjung" name="nama_pengunjung" maxlength="<?= PengunjungAturan::NAMA_MAKS ?>"
                        class="form-control<?= $kelas('nama_pengunjung') ?>" value="<?= esc(old('nama_pengunjung')) ?>" autocomplete="off">
                    <?= $galat('nama_pengunjung') ?>
                </div>
                <div class="col-md-6">
                    <label for="no_hp" class="form-label">Nomor HP tamu</label>
                    <input type="tel" id="no_hp" name="no_hp" maxlength="15" inputmode="tel"
                        class="form-control<?= $kelas('no_hp') ?>" value="<?= esc(old('no_hp')) ?>" placeholder="08xxxxxxxxxx">
                    <?= $galat('no_hp') ?>
                </div>
                <div class="col-sm-6">
                    <label for="tanggal_masuk" class="form-label">Tanggal masuk</label>
                    <input type="date" id="tanggal_masuk" name="tanggal_masuk" class="form-control"
                        min="<?= $minimal ?>" max="<?= $maks ?>" value="<?= esc(old('tanggal_masuk', $hariIni)) ?>">
                </div>
                <div class="col-sm-6">
                    <label for="tanggal_keluar" class="form-label">Tanggal keluar</label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar" class="form-control"
                        min="<?= $hariIni ?>" value="<?= esc(old('tanggal_keluar', $besok)) ?>">
                    <div class="form-text" id="info-malam" aria-live="polite"></div>
                </div>
            </div>
            <p class="teks-kecil mb-0">Batas <?= (int) $batas ?> malam tamu per minggu untuk satu kamar. Dua tamu dalam satu malam dihitung 2 malam.
                Kunjungan bisa dibatalkan sebelum tamu datang.</p>
        </div>
        <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-person-plus" aria-hidden="true"></i> Daftarkan Tamu</button>
        </div>
    </form>
<?php endif; ?>

<div class="card kartu-panel mt-4">
    <h2 class="judul-panel mb-0">Riwayat tamu</h2>
    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-people" aria-hidden="true"></i>
            <p class="mb-0">Belum ada tamu yang didaftarkan.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Tamu</th>
                        <th>Tanggal</th>
                        <th>Malam</th>
                        <th>Status</th>
                        <th>Tagihan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $k): ?>
                        <?php $st = PengunjungAturan::status($k['tanggal_masuk'], $k['tanggal_keluar'], $hariIni); ?>
                        <tr>
                            <td><div class="fw-semibold"><?= esc($k['nama_pengunjung']) ?></div><div class="teks-kecil"><?= esc($k['hp_pengunjung']) ?></div></td>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($k['tanggal_masuk'])) ?> – <?= esc(tanggal_indonesia($k['tanggal_keluar'])) ?></td>
                            <td><?= (int) $k['malam'] ?></td>
                            <td><span class="lencana <?= PengunjungAturan::LENCANA[$st] ?>"><?= PengunjungAturan::STATUS[$st] ?></span></td>
                            <td class="text-nowrap">
                                <?php if ($k['periode_tagihan'] !== null): ?>
                                    Ditagih <?= esc(preg_replace('/^\d+ /', '', tanggal_indonesia($k['periode_tagihan']))) ?>
                                <?php else: ?>
                                    <span class="teks-kecil">Belum ditagih (<?= esc(rupiah(PengunjungAturan::biaya((int) $k['malam'], $tarif))) ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($st === 'akan_datang' && $k['id_tagih_bulanan'] === null): ?>
                                    <form action="<?= site_url('penghuni/pengunjung/' . $k['id_kunjungan'] . '/batal') ?>" method="post"
                                        onsubmit="return confirm('Batalkan kunjungan <?= esc($k['nama_pengunjung'], 'js') ?>?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
    // Tampilkan jumlah malam dan perkiraan biaya saat tanggal diubah. Angka akhir tetap dihitung server.
    (function () {
        var masuk = document.getElementById('tanggal_masuk'), keluar = document.getElementById('tanggal_keluar'),
            info = document.getElementById('info-malam'), tarif = <?= json_encode($tarif) ?>;
        if (!masuk || !keluar) { return; }
        function hitung() {
            var a = new Date(masuk.value + 'T00:00:00'), b = new Date(keluar.value + 'T00:00:00');
            keluar.min = masuk.value || keluar.min;
            var malam = Math.round((b - a) / 86400000);
            info.textContent = malam > 0
                ? malam + ' malam, perkiraan biaya Rp' + Math.round(malam * tarif).toLocaleString('id-ID')
                : 'Tanggal keluar harus sesudah tanggal masuk.';
        }
        masuk.addEventListener('change', hitung);
        keluar.addEventListener('change', hitung);
        hitung();
    })();
</script>
<?= $this->endSection() ?>
