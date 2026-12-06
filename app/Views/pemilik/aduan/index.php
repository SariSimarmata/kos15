<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Daftar aduan untuk pemilik (Kartu 7), dengan nama pelapor dan kamar.
 * Data dari Pemilik\Aduan::index(): $daftar, $status dan $jenis (filter aktif), $jumlah (per status).
 */
use App\Libraries\AduanAturan;

$total = array_sum($jumlah);

// Alamat daftar dengan filter yang dipertahankan, mis. ganti status tanpa menghapus jenis.
$alamat = static function (string $status, string $jenis): string {
    $q = array_filter(['status' => $status, 'jenis' => $jenis], static fn ($v) => $v !== '');

    return site_url('pemilik/aduan') . ($q === [] ? '' : '?' . http_build_query($q));
};
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Aduan</h1>
    <p class="mb-0"><?= (int) $jumlah['dilaporkan'] ?> aduan baru, <?= (int) $jumlah['diproses'] ?> sedang diproses, <?= (int) $jumlah['selesai'] ?> selesai.</p>
</div>

<div class="card kartu-panel">
    <nav class="tab-status" aria-label="Filter status">
        <a href="<?= $alamat('', $jenis) ?>" class="<?= $status === '' ? 'aktif' : '' ?>" <?= $status === '' ? 'aria-current="page"' : '' ?>>
            Semua <span class="angka"><?= $total ?></span>
        </a>
        <?php foreach (AduanAturan::STATUS as $kunci => $label): ?>
            <a href="<?= $alamat($kunci, $jenis) ?>" class="<?= $status === $kunci ? 'aktif' : '' ?>" <?= $status === $kunci ? 'aria-current="page"' : '' ?>>
                <?= esc($label) ?> <span class="angka"><?= (int) $jumlah[$kunci] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <nav class="tab-status" aria-label="Filter jenis">
        <a href="<?= $alamat($status, '') ?>" class="<?= $jenis === '' ? 'aktif' : '' ?>" <?= $jenis === '' ? 'aria-current="page"' : '' ?>>Semua jenis</a>
        <?php foreach (AduanAturan::JENIS as $kunci => $label): ?>
            <a href="<?= $alamat($status, $kunci) ?>" class="<?= $jenis === $kunci ? 'aktif' : '' ?>" <?= $jenis === $kunci ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($daftar === []): ?>
        <div class="kosong-panel">
            <i class="bi bi-chat-left-text" aria-hidden="true"></i>
            <p class="mb-0">
                Belum ada aduan<?= $jenis !== '' ? ' jenis ' . esc(mb_strtolower(AduanAturan::JENIS[$jenis])) : '' ?><?= $status !== '' ? ' berstatus ' . esc(mb_strtolower(AduanAturan::STATUS[$status])) : '' ?>.
            </p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tabel-kos">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Penghuni</th>
                        <th>Kamar</th>
                        <th>Jenis</th>
                        <th>Isi aduan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $a): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(tanggal_indonesia($a['tanggal_aduan'])) ?></td>
                            <td><?= esc($a['nama']) ?></td>
                            <td><?= esc($a['nomor_kamar'] ?? 'Fasilitas umum') ?></td>
                            <td>
                                <?= esc(AduanAturan::JENIS[$a['jenis_aduan']] ?? $a['jenis_aduan']) ?>
                                <?php if (! empty($a['kategori'])): ?><br><span class="teks-kecil text-muted"><?= esc(AduanAturan::SUBKATEGORI[$a['kategori']] ?? $a['kategori']) ?></span><?php endif; ?>
                            </td>
                            <td><?= esc(mb_strimwidth((string) $a['deskripsi'], 0, 90, '...')) ?></td>
                            <td><span class="lencana <?= AduanAturan::LENCANA[$a['status_aduan']] ?? 'lencana-abu' ?>"><?= esc(AduanAturan::STATUS[$a['status_aduan']] ?? $a['status_aduan']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= site_url('pemilik/aduan/' . $a['id_aduan']) ?>" class="btn btn-sm btn-outline-primary">Kelola</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
