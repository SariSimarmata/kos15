<?= $this->extend('layouts/pemilik') ?>

<?= $this->section('content') ?>
<?php
/*
 * Input meteran bulanan (Kartu 6). Data dari Pemilik\Meteran::index():
 * $periode (YYYY-MM), $periodeMaks, $jatuhTempo, $info (InfoKosModel::ambil()), $lantai (tab awal),
 * $perLantai [1 => sewa lantai 1, 2 => sewa lantai 2] (tiap baris punya 'posisi' = urutan di seluruh kos),
 * $jumlahSemua, $airBulan (biaya air seluruh kos bulan itu atau null), $sampahBulan, $tarifSampah (rupiah per penghuni).
 *
 * Susunan halaman: 1) bulan pemakaian dan tarif, 2) kartu air (diisi sekali untuk seluruh kos),
 * 3) tab lantai berisi meteran listrik lantai itu dan detail tagihan per penghuni, lalu tombol Buat Tagihan.
 * Tab berganti tanpa memuat ulang halaman supaya isian air tidak hilang.
 */
use App\Models\TagihanBulananModel;
use App\Models\TagihanModel;

$rincian     = (array) session('rincian_meteran');
$namaPeriode = TagihanModel::periode(['periode' => $periode, 'jenis_tagihan' => 'listrik_air']);
$nilai       = static fn (string $kolom, string $bawaan = ''): string => (string) old($kolom, $bawaan);

$airTetap      = $airBulan !== null;      // air seluruh kos sudah dicatat saat salah satu lantai ditagih
$tampilMeter   = static fn ($angka): string => TagihanBulananModel::tampilSatuan((int) round(((float) $angka) * 100));
$airAwalNilai  = $airTetap ? $tampilMeter($airBulan['meteran_awal']) : $nilai('air_awal');
$airAkhirNilai = $airTetap ? $tampilMeter($airBulan['meteran_akhir']) : $nilai('air_akhir');
$nAir          = $airTetap ? (int) $airBulan['jumlah_penanggung'] : (int) $jumlahSemua;

// Daftar penghuni tiap lantai untuk perhitungan detail di browser
$dataLantai = [1 => [], 2 => []];
foreach ([1, 2] as $l) {
    foreach ($perLantai[$l] as $b) {
        $dataLantai[$l][] = ['nama' => $b['nama_penghuni'], 'kamar' => $b['nomor_kamar'], 'pos' => (int) $b['posisi'], 'tamu' => (int) ($b['biaya_tamu'] ?? 0)];
    }
}
$bendera = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<div class="header-halaman">
    <h1 class="judul-halaman mb-1">Input Meteran Bulanan</h1>
    <p class="mb-0">Listrik dihitung per lantai dan dibagi rata ke penghuni lantai itu. Air satu meteran untuk seluruh kos dan dibagi rata ke semua penghuni. Sampah tetap <?= esc(rupiah($tarifSampah)) ?> per penghuni.</p>
</div>

<?php if ($rincian !== []): ?>
    <div class="card kartu-panel mb-3">
        <h2 class="judul-panel mb-0">Hasil perhitungan Lantai <?= (int) $rincian['lantai'] ?></h2>
        <div class="kotak-ringkasan">
            <div class="baris-info"><span>Listrik <?= esc($rincian['kwh']) ?> kWh × <?= esc(rupiah($rincian['tarif_listrik'])) ?> ÷ <?= (int) $rincian['jumlah_penghuni'] ?> penghuni lantai</span><span><?= esc(rupiah($rincian['listrik'])) ?></span></div>
            <div class="baris-info"><span>Air seluruh kos <?= esc($rincian['m3']) ?> m³ × <?= esc(rupiah($rincian['tarif_air'])) ?> ÷ <?= (int) $rincian['jumlah_semua'] ?> penghuni kos</span><span><?= esc(rupiah($rincian['air_total'])) ?></span></div>
            <div class="baris-info"><span>Sampah <?= esc(rupiah($rincian['tarif_sampah'])) ?> × <?= (int) $rincian['jumlah_semua'] ?> penghuni kos</span><span><?= esc(rupiah($rincian['sampah_total'])) ?></span></div>
        </div>
        <?php foreach ($rincian['tagihan'] as $r): ?>
            <div class="kotak-ringkasan">
                <div class="fw-semibold mb-1"><?= esc($r['nama']) ?> (kamar <?= esc($r['kamar']) ?>)</div>
                <div class="baris-info"><span>Listrik</span><span><?= esc(rupiah($r['listrik'])) ?></span></div>
                <div class="baris-info"><span>Air</span><span><?= esc(rupiah($r['air'])) ?></span></div>
                <div class="baris-info"><span>Sampah</span><span><?= esc(rupiah($r['sampah'])) ?></span></div>
                <?php if (($r['pengunjung'] ?? 0) > 0): ?>
                    <div class="baris-info"><span>Tamu menginap <?= (int) $r['malam_tamu'] ?> malam</span><span><?= esc(rupiah($r['pengunjung'])) ?></span></div>
                <?php endif; ?>
                <div class="baris-info fw-semibold"><span>Total, jatuh tempo <?= esc(tanggal_indonesia($r['tanggal_jatuh_tempo'])) ?></span><span><?= esc(rupiah($r['total'])) ?></span></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card kartu-panel">
    <!-- 1. Bulan pemakaian dan tarif -->
    <div class="border rounded p-3 mb-3">
        <div class="row g-3">
            <div class="col-md-7">
                <form action="<?= site_url('pemilik/meteran') ?>" method="get">
                    <input type="hidden" name="lantai" value="<?= (int) $lantai ?>">
                    <label for="periode" class="form-label fw-semibold">Bulan pemakaian</label>
                    <div class="d-flex gap-2">
                        <input type="month" id="periode" name="periode" class="form-control" style="max-width: 16rem;"
                            value="<?= esc($periode) ?>" max="<?= esc($periodeMaks) ?>" required>
                        <button type="submit" class="btn btn-outline-primary">Tampilkan</button>
                    </div>
                </form>
            </div>
            <div class="col-md-5">
                <div class="baris-info"><span>Listrik</span><span class="fw-semibold"><?= esc(rupiah($info['tarif_listrik_per_kwh'])) ?> / kWh</span></div>
                <div class="baris-info"><span>Air</span><span class="fw-semibold"><?= esc(rupiah($info['tarif_air_per_m3'])) ?> / m³</span></div>
                <div class="baris-info"><span>Sampah</span><span class="fw-semibold"><?= esc(rupiah($tarifSampah)) ?> / penghuni</span></div>
            </div>
        </div>
        <p class="teks-kecil mt-2 mb-0">
            Tarif diubah di <a href="<?= site_url('pemilik/info-kos') ?>">Info Kos dan Tarif</a>.
            Tagihan <?= esc($namaPeriode) ?> jatuh tempo <?= esc(tanggal_indonesia($jatuhTempo)) ?>
            (tanggal <?= TagihanBulananModel::TANGGAL_JATUH_TEMPO ?> bulan berikutnya, paling cepat <?= TagihanBulananModel::HARI_MINIMAL ?> hari dari hari ini).
        </p>
    </div>

    <form action="<?= site_url('pemilik/meteran/simpan') ?>" method="post" novalidate id="form-meteran">
        <?= csrf_field() ?>
        <input type="hidden" name="periode" value="<?= esc($periode) ?>">

        <!-- 2. Air: satu meteran untuk seluruh kos, diisi sekali -->
        <div class="border rounded p-3 mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-2"><h2 class="h6 fw-semibold mb-2">Air</h2></div>
                <div class="col-md-4">
                    <label for="air_awal" class="form-label">Meteran awal (m³)</label>
                    <input type="text" inputmode="decimal" id="air_awal" name="air_awal" class="form-control"
                        value="<?= esc($airAwalNilai) ?>" <?= $airTetap ? 'readonly' : '' ?> required>
                </div>
                <div class="col-md-4">
                    <label for="air_akhir" class="form-label">Meteran akhir (m³)</label>
                    <input type="text" inputmode="decimal" id="air_akhir" name="air_akhir" class="form-control"
                        value="<?= esc($airAkhirNilai) ?>" <?= $airTetap ? 'readonly' : '' ?> required>
                </div>
                <div class="col-md-2"><div class="fw-semibold pb-2" id="air-total" aria-live="polite"></div></div>
            </div>
            <div class="teks-kecil mt-1">
                <?php if ($airTetap): ?>
                    Sudah dicatat saat tagihan salah satu lantai dibuat, jadi tidak bisa diubah lagi bulan ini. Dibagi <?= $nAir ?> penghuni kos.
                <?php else: ?>
                    Satu meteran untuk seluruh kos, cukup diisi sekali. Dibagi rata ke <?= (int) $jumlahSemua ?> penghuni kos (kedua lantai).
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Tab lantai: listrik dan detail tagihan per penghuni -->
        <ul class="nav nav-tabs" role="tablist" aria-label="Pilih lantai">
            <?php foreach ([1, 2] as $l): ?>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link tab-lantai <?= $lantai === $l ? 'active' : '' ?>" data-lantai="<?= $l ?>">
                        Lantai <?= $l ?> <span class="angka-filter"><?= count($perLantai[$l]) ?> penghuni</span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php foreach ([1, 2] as $l): ?>
            <?php
            $penghuni    = $perLantai[$l];
            $jumlahL     = count($penghuni);
            $sudahDibuat = $jumlahL > 0 && count(array_filter($penghuni, static fn (array $b): bool => $b['id_tagih_bulanan'] !== null)) > 0;
            ?>
            <div class="border border-top-0 rounded-bottom p-3 pane-lantai <?= $lantai === $l ? '' : 'd-none' ?>" data-lantai="<?= $l ?>">
                <?php if ($jumlahL === 0): ?>
                    <div class="kosong-panel">
                        <i class="bi bi-speedometer2" aria-hidden="true"></i>
                        <p class="mb-0">Tidak ada penghuni dengan sewa aktif di Lantai <?= $l ?> pada bulan ini.</p>
                    </div>
                <?php elseif ($sudahDibuat): ?>
                    <div class="kosong-panel pb-2">
                        <i class="bi bi-check-circle" aria-hidden="true"></i>
                        <p class="mb-0">Tagihan Lantai <?= $l ?> bulan ini sudah dibuat.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="tabel-kos">
                            <thead><tr><th>Penghuni</th><th>Listrik</th><th>Air</th><th>Sampah</th><th>Tamu</th></tr></thead>
                            <tbody>
                                <?php foreach ($penghuni as $b): ?>
                                    <tr>
                                        <td><div class="fw-semibold"><?= esc($b['nama_penghuni']) ?></div><div class="teks-kecil">Kamar <?= esc($b['nomor_kamar']) ?></div></td>
                                        <?php if ($b['id_tagih_bulanan'] !== null): ?>
                                            <td><?= esc(rupiah($b['tagihan_listrik'])) ?></td>
                                            <td><?= esc(rupiah($b['tagihan_air'])) ?></td>
                                            <td><?= esc(rupiah($b['tagihan_sampah'])) ?></td>
                                            <td><?= esc(rupiah($b['tagihan_pengunjung'] ?? 0)) ?></td>
                                        <?php else: ?>
                                            <td colspan="4"><span class="teks-kecil">Belum ditagih</span></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2"><h2 class="h6 fw-semibold mb-2">Listrik</h2></div>
                        <div class="col-md-4">
                            <label for="listrik_awal_<?= $l ?>" class="form-label">Meteran awal (kWh)</label>
                            <input type="text" inputmode="decimal" id="listrik_awal_<?= $l ?>" name="listrik_awal_<?= $l ?>" class="form-control"
                                value="<?= esc($nilai('listrik_awal_' . $l)) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="listrik_akhir_<?= $l ?>" class="form-label">Meteran akhir (kWh)</label>
                            <input type="text" inputmode="decimal" id="listrik_akhir_<?= $l ?>" name="listrik_akhir_<?= $l ?>" class="form-control"
                                value="<?= esc($nilai('listrik_akhir_' . $l)) ?>" required>
                        </div>
                        <div class="col-md-2"><div class="fw-semibold pb-2" id="listrik-total-<?= $l ?>" aria-live="polite"></div></div>
                    </div>

                    <div class="fw-semibold mt-3 mb-1">Detail tagihan per penghuni Lantai <?= $l ?></div>
                    <div class="border rounded p-2 table-responsive" id="detail-<?= $l ?>" aria-live="polite"></div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" name="lantai" value="<?= $l ?>" class="btn btn-primary"
                            onclick="return confirm('Tagihan Lantai <?= $l ?> yang sudah dibuat tidak bisa dibuat ulang untuk bulan yang sama. Lanjutkan?');">
                            Buat Tagihan Lantai <?= $l ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </form>
</div>

<script>
    (function () {
        var tarifListrik = <?= json_encode((float) $info['tarif_listrik_per_kwh']) ?>;
        var tarifAir = <?= json_encode((float) $info['tarif_air_per_m3']) ?>;
        var tarifSampah = <?= json_encode((int) $tarifSampah) ?>;
        var nKos = <?= (int) $nAir ?>;
        var airTetap = <?= $airTetap ? json_encode((int) round((float) $airBulan['total_biaya'])) : 'null' ?>;
        var penghuni = <?= json_encode($dataLantai, $bendera) ?>;
        var f = document.getElementById('form-meteran');

        var rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
        var esc = function (t) {
            return String(t).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        };
        // Angka meteran menjadi bilangan "per seratus" (maks. 2 desimal), sama seperti keSeratus() di server
        var seratus = function (id) {
            var el = f.elements[id];
            if (!el) { return null; }
            var v = el.value.trim().replace(',', '.');
            return /^\d+(\.\d{1,2})?$/.test(v) ? Math.round(parseFloat(v) * 100) : null;
        };
        // Sama seperti hitungPemakaian() di server: dibulatkan ke rupiah terdekat, setengah ke atas
        var hitung = function (idAwal, idAkhir, tarif) {
            var aw = seratus(idAwal), ak = seratus(idAkhir);
            if (aw === null || ak === null) { return { status: 'kosong' }; }
            if (ak < aw) { return { status: 'salah' }; }
            return { status: 'ok', biaya: Math.floor(((ak - aw) * Math.round(tarif * 100) * 2 + 10000) / 20000) };
        };
        // Sama seperti bagiRata() di server: sisa rupiah diberikan ke orang pertama dan seterusnya
        var bagi = function (total, n, i) {
            n = Math.max(1, n);
            return Math.floor(total / n) + (i < total % n ? 1 : 0);
        };

        function hasilAir() {
            return airTetap !== null ? { status: 'ok', biaya: airTetap } : hitung('air_awal', 'air_akhir', tarifAir);
        }

        function tampilTotal(id, h) {
            var el = document.getElementById(id);
            if (!el) { return; }
            if (h.status === 'ok') {
                el.className = 'fw-semibold pb-2';
                el.textContent = '= ' + rp(h.biaya);
            } else if (h.status === 'salah') {
                el.className = 'teks-kecil text-danger pb-2';
                el.textContent = 'Meteran akhir lebih kecil dari awal';
            } else {
                el.className = 'fw-semibold pb-2';
                el.textContent = '';
            }
        }

        function renderLantai(l) {
            var box = document.getElementById('detail-' + l);
            if (!box) { return; }
            var listrik = hitung('listrik_awal_' + l, 'listrik_akhir_' + l, tarifListrik);
            var air = hasilAir();
            tampilTotal('listrik-total-' + l, listrik);

            if (listrik.status !== 'ok' || air.status !== 'ok') {
                box.innerHTML = '<div class="teks-kecil">Isi meteran air dan meteran listrik Lantai ' + l + ' untuk melihat detail tagihan.</div>';
                return;
            }
            var daftar = penghuni[l], jumlah = daftar.length, jumlahTotal = 0, baris = '';
            daftar.forEach(function (p, i) {
                var li = bagi(listrik.biaya, jumlah, i);
                var ai = p.pos < nKos ? bagi(air.biaya, nKos, p.pos) : Math.floor(air.biaya / Math.max(1, nKos));
                var tamu = p.tamu || 0;
                var total = li + ai + tarifSampah + tamu;
                jumlahTotal += total;
                baris += '<tr><td><div class="fw-semibold">' + esc(p.nama) + '</div><div class="teks-kecil">Kamar ' + esc(p.kamar) + '</div></td>' +
                    '<td>' + rp(li) + '</td><td>' + rp(ai) + '</td><td>' + rp(tarifSampah) + '</td><td>' + rp(tamu) + '</td>' +
                    '<td class="fw-semibold">' + rp(total) + '</td></tr>';
            });
            box.innerHTML = '<table class="tabel-kos"><thead><tr><th>Penghuni</th><th>Listrik</th><th>Air</th><th>Sampah</th><th>Tamu</th><th>Total</th></tr></thead><tbody>' +
                baris + '</tbody></table>' +
                '<div class="teks-kecil mt-2">Listrik lantai ' + rp(listrik.biaya) + ' ÷ ' + jumlah + ' penghuni lantai. Air kos ' + rp(air.biaya) +
                ' ÷ ' + nKos + ' penghuni kos. Perkiraan, angka akhir dihitung ulang saat tagihan dibuat.</div>';
        }

        function renderSemua() {
            tampilTotal('air-total', hasilAir());
            [1, 2].forEach(renderLantai);
        }

        // Ganti tab tanpa memuat ulang halaman, supaya isian air tidak hilang
        function tampilTab(l) {
            Array.prototype.forEach.call(document.querySelectorAll('.tab-lantai'), function (b) {
                b.classList.toggle('active', parseInt(b.getAttribute('data-lantai'), 10) === l);
            });
            Array.prototype.forEach.call(document.querySelectorAll('.pane-lantai'), function (p) {
                p.classList.toggle('d-none', parseInt(p.getAttribute('data-lantai'), 10) !== l);
            });
            if (window.history && history.replaceState) {
                var u = new URL(window.location.href);
                u.searchParams.set('lantai', l);
                history.replaceState(null, '', u);
            }
        }
        Array.prototype.forEach.call(document.querySelectorAll('.tab-lantai'), function (b) {
            b.addEventListener('click', function () { tampilTab(parseInt(b.getAttribute('data-lantai'), 10)); });
        });

        // Enter di kolom isian tidak boleh mengirim form: tombol yang ditekan menentukan lantainya
        f.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT') { e.preventDefault(); }
        });

        f.addEventListener('input', renderSemua);
        renderSemua();
    })();
</script>
<?= $this->endSection() ?>
