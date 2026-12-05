<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * WhatsApp Otomatis. Data dari Pemilik\Whatsapp::index().
 * Hanya memakai komponen yang sudah ada di public/css/kos15.css.
 */
use App\Libraries\WhatsappGateway;

$lencana = [
    'menunggu' => ['Menunggu', 'lencana-kuning'],
    'terkirim' => ['Terkirim', 'lencana-hijau'],
    'gagal'    => ['Gagal', 'lencana-merah'],
];
$kartu = [
    'menunggu' => ['Menunggu dikirim', 'bi-hourglass-split'],
    'terkirim' => ['Terkirim', 'bi-check2-circle'],
    'gagal'    => ['Gagal', 'bi-exclamation-circle'],
];
$labelPeran = ['penghuni' => 'Penghuni', 'calon_penghuni' => 'Calon penghuni', 'pemilik' => 'Pemilik'];
$waktu = static fn (?string $w): string => $w === null || $w === ''
    ? '-' : tanggal_indonesia($w) . ', ' . date('H.i', strtotime($w)) . ' WIB';
?>

<div class="header-halaman d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h1 class="judul-halaman mb-1">WhatsApp Otomatis</h1>
        <p class="mb-0">Notifikasi penting juga dikirim ke nomor HP penerima.</p>
    </div>
    <form action="<?= site_url('pemilik/whatsapp/kirim') ?>" method="post" onsubmit="this.querySelector('button').disabled = true;">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary" <?= $jumlah['menunggu'] === 0 || ! $siap ? 'disabled' : '' ?>>
            <i class="bi bi-send me-1" aria-hidden="true"></i> Kirim Antrean Sekarang
        </button>
    </form>
</div>

<?php if (! $aktif): ?>
    <div class="kotak-merah mb-3">WhatsApp otomatis dimatikan (WHATSAPP_AKTIF=false). Notifikasi baru tidak masuk antrean.</div>
<?php endif; ?>
<?php if ($gateway === 'simulasi'): ?>
    <div class="banner-info mb-3"><strong>Mode simulasi.</strong> Belum ada pesan yang benar-benar dikirim ke WhatsApp. Isi WHATSAPP_GATEWAY dan FONNTE_TOKEN di file .env untuk mengirim sungguhan.</div>
<?php elseif (! $siap): ?>
    <div class="kotak-merah mb-3">FONNTE_TOKEN di file .env belum diisi. Pesan tetap menunggu sampai token diisi.</div>
<?php endif; ?>

<?php if ($gateway !== 'simulasi'): ?>
    <?php if ($jadwal['aktif']): ?>
        <div class="banner-info mb-3">
            <strong>Penjadwal aktif.</strong> Pengingat tagihan dikirim otomatis tiap hari pukul <?= esc($jadwal['jam']) ?> WIB
            (jam diatur di Info Kos), dan antrean dikirim tiap menit.
            <?php if ($jadwal['hari_pengingat'] !== null): ?>Pengingat terakhir dibuat: <?= esc(tanggal_indonesia($jadwal['hari_pengingat'])) ?>.<?php endif; ?>
        </div>
    <?php else: ?>
        <div class="kotak-merah mb-3">
            <strong>Penjadwal belum berjalan.</strong> Selama ini mati, tidak ada pengingat yang dibuat dan pesan hanya terkirim bila tombol
            "Kirim Antrean Sekarang" ditekan. Klik dua kali <code>jalankan_wa.bat</code> (atau jalankan <code>php spark wa:jalan</code>)
            dan biarkan jendelanya terbuka.
            <?php if ($jadwal['terakhir'] !== null): ?>Terakhir aktif: <?= esc($waktu($jadwal['terakhir'])) ?>.<?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($kartu as $kunci => [$label, $ikon]): ?>
        <div class="col-sm-4">
            <div class="kartu-statistik">
                <span class="ikon-kotak"><i class="bi <?= $ikon ?>" aria-hidden="true"></i></span>
                <div class="label"><?= esc($label) ?></div>
                <div class="angka"><?= (int) $jumlah[$kunci] ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="kartu-putih mb-4">
    <div class="judul-kartu mb-3">Riwayat Pengiriman</div>
    <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Filter status WhatsApp">
        <a href="<?= site_url('pemilik/whatsapp') ?>" class="chip-filter <?= $filter === 'semua' ? 'aktif' : '' ?>">
            Semua <span class="angka-filter"><?= (int) array_sum($jumlah) ?></span>
        </a>
        <?php foreach ($lencana as $kunci => [$label]): ?>
            <a href="<?= site_url('pemilik/whatsapp?status=' . $kunci) ?>" class="chip-filter <?= $filter === $kunci ? 'aktif' : '' ?>">
                <?= esc($label) ?> <span class="angka-filter"><?= (int) $jumlah[$kunci] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($pesan === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-whatsapp" aria-hidden="true"></i>
            <p class="mb-0">Belum ada pesan WhatsApp di daftar ini.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Penerima</th>
                        <th>Pesan</th>
                        <th>Status</th>
                        <th>Waktu kirim</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pesan as $p): ?>
                        <?php
                        [$teks, $kelas] = $lencana[$p['status_wa']];
                        if (str_starts_with((string) $p['keterangan_wa'], WhatsappGateway::AWALAN_SIMULASI)) {
                            $teks = 'Simulasi';
                            $kelas = 'lencana-biru';
                        }
                        ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold"><?= esc($p['nama']) ?></div>
                                <div class="teks-kecil"><?= esc($p['no_hp']) ?></div>
                            </td>
                            <td style="min-width: 260px;">
                                <?= esc($p['pesan']) ?>
                                <span class="sub">Dibuat <?= esc($waktu($p['waktu_kirim'])) ?></span>
                            </td>
                            <td>
                                <span class="lencana <?= $kelas ?>"><?= esc($teks) ?></span>
                                <?php if (! empty($p['keterangan_wa'])): ?>
                                    <span class="sub"><?= esc($p['keterangan_wa']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap"><?= esc($waktu($p['status_wa'] === 'menunggu' ? null : $p['waktu_kirim_wa'])) ?></td>
                            <td class="text-end">
                                <?php if ($p['status_wa'] === 'gagal'): ?>
                                    <form action="<?= site_url('pemilik/whatsapp/' . $p['id_notifikasi'] . '/ulang') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn-garis-kecil">
                                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Kirim ulang
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="teks-kecil">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pager !== null && $pager->getPageCount() > 1): ?>
            <div class="mt-3"><?= $pager->links() ?></div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="kartu-putih">
    <div class="judul-kartu mb-3">Notifikasi yang Dikirim lewat WhatsApp</div>
    <div class="table-responsive">
        <table class="tabel-kos">
            <thead>
                <tr><th>Penerima</th><th>Isi notifikasi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($aturan as $peran => $daftar): ?>
                    <tr>
                        <td class="text-nowrap fw-semibold"><?= esc($labelPeran[$peran] ?? $peran) ?></td>
                        <td>
                            <?php foreach ($daftar as $keterangan): ?>
                                <span class="chip-fasilitas"><?= esc($keterangan) ?></span>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="teks-kecil mt-2 mb-0">Tombol WhatsApp manual hanya ada di form survei, memakai nomor di Info Kos.</p>
</div>
<?= $this->endSection() ?>
