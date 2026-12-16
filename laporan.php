<?php
require_once 'config/koneksi.php';
$page_title = 'Laporan Views & Log Aktivitas';
$page_subtitle = 'Tampilan langsung dari Database Views dan tabel audit trigger';

$v_pendapatan = $pdo->query("SELECT * FROM v_laporan_pendapatan_kamar ORDER BY tgl_bayar DESC")->fetchAll();
$v_layanan = $pdo->query("SELECT * FROM v_rekap_layanan_tamu ORDER BY id_reservasi DESC")->fetchAll();
$logs = $pdo->query("SELECT * FROM log_aktivitas ORDER BY id_log DESC LIMIT 30")->fetchAll();

include 'includes/header.php';
?>

<div class="card p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin me-2 text-warning"></i>Laporan Pendapatan Kamar (View: <code>v_laporan_pendapatan_kamar</code>)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Reservasi</th>
                    <th>Nama Tamu</th>
                    <th>No. Kamar</th>
                    <th>Tipe Kamar</th>
                    <th>Tgl Bayar</th>
                    <th>Metode</th>
                    <th class="text-end">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($v_pendapatan as $vp): ?>
                <tr>
                    <td><code><?= h($vp['id_reservasi']) ?></code></td>
                    <td><?= h($vp['nama_lengkap']) ?></td>
                    <td><?= h($vp['nomor_kamar']) ?></td>
                    <td><?= h($vp['nama_tipe']) ?></td>
                    <td><?= h($vp['tgl_bayar']) ?></td>
                    <td><?= h($vp['metode']) ?></td>
                    <td class="text-end fw-semibold"><?= rupiah($vp['jml_pembayaran']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-cup-hot me-2 text-warning"></i>Rekap Layanan Tamu (View: <code>v_rekap_layanan_tamu</code>)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Reservasi</th>
                            <th>Tamu</th>
                            <th>Layanan</th>
                            <th class="text-end">Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($v_layanan as $vl): ?>
                        <tr>
                            <td><code><?= h($vl['id_reservasi']) ?></code></td>
                            <td><?= h($vl['nama_lengkap']) ?></td>
                            <td><?= h($vl['nama_layanan']) ?></td>
                            <td class="text-end"><?= rupiah($vl['biaya_layanan']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-activity me-2 text-warning"></i>Log Aktivitas (Trigger: <code>trg_log_reservasi_update</code>)</h6>
            <?php if (empty($logs)): ?>
                <p class="text-muted small mb-0">Belum ada log tercatat.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aksi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $lg): ?>
                            <tr>
                                <td class="small text-nowrap"><?= h($lg['waktu']) ?></td>
                                <td><span class="badge bg-info text-dark"><?= h($lg['aktivitas']) ?></span></td>
                                <td class="small"><?= h($lg['keterangan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
