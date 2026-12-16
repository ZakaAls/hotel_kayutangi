<?php
require_once 'config/koneksi.php';
$page_title = 'Dashboard';
$page_subtitle = 'Ringkasan operasional Hotel Kayutangi Banjarmasin';

// Statistik utama
$total_tamu = $pdo->query("SELECT COUNT(*) FROM tamu")->fetchColumn();
$kamar_tersedia = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Tersedia'")->fetchColumn();
$kamar_terisi = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status_kamar = 'Terisi'")->fetchColumn();
$reservasi_aktif = $pdo->query("SELECT COUNT(*) FROM reservasi WHERE status_reservasi IN ('Dipesan','Dikonfirmasi','Checkin')")->fetchColumn();
$total_pendapatan = $pdo->query("SELECT COALESCE(SUM(jml_pembayaran), 0) FROM pembayaran")->fetchColumn();

// Cek status kamar via Stored Procedure sp_cek_status_kamar
$hasil_cek_kamar = null;
$selected_kamar = $_GET['cek_kamar'] ?? '';
if ($selected_kamar !== '') {
    $stmt = $pdo->prepare("CALL sp_cek_status_kamar(?)");
    $stmt->execute([$selected_kamar]);
    $hasil_cek_kamar = $stmt->fetchColumn();
    $stmt->closeCursor();
}

$daftar_kamar = $pdo->query("SELECT id_kamar, nomor_kamar, status_kamar FROM kamar ORDER BY nomor_kamar")->fetchAll();
$reservasi_terbaru = $pdo->query("SELECT * FROM v_info_reservasi_petugas ORDER BY tgl_checkin DESC LIMIT 8")->fetchAll();
$log_terbaru = $pdo->query("SELECT * FROM log_aktivitas ORDER BY id_log DESC LIMIT 6")->fetchAll();

include 'includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-3">
            <div class="text-muted small">Total Tamu Terdaftar</div>
            <div class="fs-3 fw-bold mt-1"><?= (int)$total_tamu ?></div>
            <div class="small text-secondary mt-1"><i class="bi bi-people me-1"></i> Database Tamu</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3" style="border-left-color:#5F7A61;">
            <div class="text-muted small">Kamar Tersedia / Terisi</div>
            <div class="fs-3 fw-bold mt-1"><?= (int)$kamar_tersedia ?> <span class="fs-6 text-muted fw-normal">/ <?= (int)$kamar_terisi ?> terisi</span></div>
            <div class="small text-success mt-1"><i class="bi bi-door-open me-1"></i> Total <?= (int)($kamar_tersedia + $kamar_terisi) ?> kamar</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3" style="border-left-color:#4B6F8A;">
            <div class="text-muted small">Reservasi Aktif</div>
            <div class="fs-3 fw-bold mt-1"><?= (int)$reservasi_aktif ?></div>
            <div class="small text-primary mt-1"><i class="bi bi-calendar-check me-1"></i> Dipesan / Check-in</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-3" style="border-left-color:#7D4E6D;">
            <div class="text-muted small">Total Pendapatan</div>
            <div class="fs-4 fw-bold mt-1"><?= rupiah($total_pendapatan) ?></div>
            <div class="small text-secondary mt-1"><i class="bi bi-cash-stack me-1"></i> Akumulasi Pembayaran</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-table me-2 text-warning"></i>Reservasi Terbaru (View: <code>v_info_reservasi_petugas</code>)</h6>
                <a href="reservasi.php" class="btn btn-sm btn-outline-primary">Kelola Reservasi</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Tamu</th>
                            <th>Petugas</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservasi_terbaru as $r): ?>
                        <tr>
                            <td><span class="fw-semibold"><?= h($r['id_reservasi']) ?></span></td>
                            <td><?= h($r['nama_tamu']) ?></td>
                            <td><?= h($r['petugas_resepsionis']) ?></td>
                            <td><?= h($r['tgl_checkin']) ?></td>
                            <td><?= h($r['tgl_checkout']) ?></td>
                            <td>
                                <?php
                                $badge = match(trim($r['status_reservasi'])) {
                                    'Selesai', 'Lunas' => 'badge-status-selesai',
                                    'Checkin' => 'badge-status-checkin',
                                    'Dikonfirmasi' => 'badge-status-dikonfirmasi',
                                    'Batal' => 'badge-status-batal',
                                    default => 'badge-status-dipesan',
                                };
                                ?>
                                <span class="badge <?= $badge ?>"><?= h($r['status_reservasi']) ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card p-3 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-search me-2 text-warning"></i>Cek Status Kamar (<code>sp_cek_status_kamar</code>)</h6>
            <form method="GET" class="d-flex gap-2">
                <select name="cek_kamar" class="form-select" required>
                    <option value="">-- Pilih Kamar --</option>
                    <?php foreach ($daftar_kamar as $km): ?>
                        <option value="<?= h($km['id_kamar']) ?>" <?= $selected_kamar === $km['id_kamar'] ? 'selected' : '' ?>>
                            Kamar <?= h($km['nomor_kamar']) ?> (<?= h($km['id_kamar']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-warning text-white fw-semibold">Cek</button>
            </form>
            <?php if ($hasil_cek_kamar): ?>
                <div class="alert alert-info-luxury mt-3 mb-0 small">
                    <i class="bi bi-info-circle me-1"></i> <?= h($hasil_cek_kamar) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-journal-text me-2 text-warning"></i>Log Aktivitas Trigger</h6>
            <?php if (empty($log_terbaru)): ?>
                <p class="text-muted small mb-0">Belum ada log perubahan status reservasi. Ubah status di menu Reservasi untuk melihat kerja trigger <code>trg_log_reservasi_update</code>.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($log_terbaru as $log): ?>
                    <li class="list-group-item px-0">
                        <div class="fw-semibold text-primary"><?= h($log['aktivitas']) ?> — <?= h($log['waktu']) ?></div>
                        <div class="text-muted"><?= h($log['keterangan']) ?></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
