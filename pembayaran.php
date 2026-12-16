<?php
require_once 'config/koneksi.php';
$page_title = 'Pembayaran';
$page_subtitle = 'Catat transaksi pembayaran & cek pelunasan otomatis via trigger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah') {
            // id_bayar bukan AUTO_INCREMENT pada skema SQL, sehingga dihitung MAX+1
            $next_id = (int)$pdo->query("SELECT COALESCE(MAX(id_bayar), 2000) + 1 FROM pembayaran")->fetchColumn();
            $stmt = $pdo->prepare("INSERT INTO pembayaran (id_bayar, id_reservasi, tgl_bayar, metode, jml_pembayaran) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $next_id,
                $_POST['id_reservasi'],
                $_POST['tgl_bayar'],
                $_POST['metode'],
                (int)$_POST['jml_pembayaran']
            ]);
            set_flash('success', "Pembayaran #$next_id berhasil dicatat. Jika total bayar >= tagihan, trigger trg_auto_status_lunas otomatis mengubah status reservasi menjadi Lunas.");
        } elseif ($aksi === 'hapus') {
            $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id_bayar = ?");
            $stmt->execute([(int)$_POST['id_bayar']]);
            set_flash('success', "Data pembayaran #{$_POST['id_bayar']} berhasil dihapus.");
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal mencatat pembayaran: ' . $e->getMessage());
    }
    header('Location: pembayaran.php');
    exit;
}

// Cek total bayar reservasi tertentu via Stored Procedure sp_total_bayar_reservasi
$cek_rsv = $_GET['cek_rsv'] ?? '';
$info_bayar = null;
if ($cek_rsv !== '') {
    $stmt = $pdo->prepare("CALL sp_total_bayar_reservasi(?, @total_dibayar)");
    $stmt->execute([$cek_rsv]);
    $stmt->closeCursor();
    $total_dibayar = (int)$pdo->query("SELECT @total_dibayar")->fetchColumn();
    $stmtTag = $pdo->prepare("SELECT fn_total_tagihan_reservasi(?)");
    $stmtTag->execute([$cek_rsv]);
    $total_tagihan = (int)$stmtTag->fetchColumn();
    $info_bayar = [
        'id_reservasi' => $cek_rsv,
        'dibayar' => $total_dibayar,
        'tagihan' => $total_tagihan,
        'sisa' => max(0, $total_tagihan - $total_dibayar)
    ];
}

$pembayaran_list = $pdo->query("
    SELECT p.*, r.status_reservasi, t.nama_lengkap
    FROM pembayaran p
    JOIN reservasi r ON p.id_reservasi = r.id_reservasi
    JOIN tamu t ON r.kode_tamu = t.kode_tamu
    ORDER BY p.id_bayar DESC
")->fetchAll();

$reservasi_opts = $pdo->query("
    SELECT r.id_reservasi, t.nama_lengkap, r.status_reservasi, fn_total_tagihan_reservasi(r.id_reservasi) AS tagihan
    FROM reservasi r
    JOIN tamu t ON r.kode_tamu = t.kode_tamu
    ORDER BY r.id_reservasi DESC
")->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle me-2 text-warning"></i>Input Pembayaran Baru</h6>
            <form method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-2">
                    <label class="form-label">Reservasi</label>
                    <select name="id_reservasi" class="form-select" required>
                        <?php foreach ($reservasi_opts as $ro): ?>
                            <option value="<?= h($ro['id_reservasi']) ?>">
                                <?= h($ro['id_reservasi']) ?> — <?= h($ro['nama_lengkap']) ?> (Tagihan: <?= rupiah($ro['tagihan']) ?> | <?= h($ro['status_reservasi']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Bayar</label>
                        <input type="date" name="tgl_bayar" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Metode</label>
                        <select name="metode" class="form-select">
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Kartu Debit">Kartu Debit</option>
                            <option value="Kartu Kredit">Kartu Kredit</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jumlah Pembayaran (Rp)</label>
                    <input type="number" name="jml_pembayaran" class="form-control" min="1000" step="1000" required>
                </div>
                <button type="submit" class="btn btn-warning text-white fw-semibold w-100">Simpan Pembayaran</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-calculator me-2 text-warning"></i>Cek Total Bayar & Tagihan (<code>sp_total_bayar_reservasi</code>)</h6>
            <form method="GET" class="d-flex gap-2 mb-3">
                <select name="cek_rsv" class="form-select" required>
                    <option value="">-- Pilih ID Reservasi --</option>
                    <?php foreach ($reservasi_opts as $ro): ?>
                        <option value="<?= h($ro['id_reservasi']) ?>" <?= $cek_rsv === $ro['id_reservasi'] ? 'selected' : '' ?>>
                            <?= h($ro['id_reservasi']) ?> — <?= h($ro['nama_lengkap']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Hitung</button>
            </form>
            <?php if ($info_bayar): ?>
                <div class="row g-2 text-center mt-1">
                    <div class="col-4">
                        <div class="p-3 bg-light rounded">
                            <div class="small text-muted">Total Tagihan</div>
                            <div class="fw-bold fs-5"><?= rupiah($info_bayar['tagihan']) ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 bg-success bg-opacity-10 rounded">
                            <div class="small text-success">Sudah Dibayar</div>
                            <div class="fw-bold fs-5 text-success"><?= rupiah($info_bayar['dibayar']) ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 bg-warning bg-opacity-10 rounded">
                            <div class="small text-warning-emphasis">Sisa Tagihan</div>
                            <div class="fw-bold fs-5 text-danger"><?= rupiah($info_bayar['sisa']) ?></div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-muted small mb-0">Pilih ID reservasi untuk memanggil Stored Procedure <code>sp_total_bayar_reservasi</code> dan Function <code>fn_total_tagihan_reservasi</code>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card p-3">
    <h6 class="fw-bold mb-3">Riwayat Pembayaran</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Bayar</th>
                    <th>ID Reservasi</th>
                    <th>Nama Tamu</th>
                    <th>Tgl Bayar</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Status Reservasi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pembayaran_list as $p): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int)$p['id_bayar'] ?></td>
                    <td><code><?= h($p['id_reservasi']) ?></code></td>
                    <td><?= h($p['nama_lengkap']) ?></td>
                    <td><?= h($p['tgl_bayar']) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= h($p['metode']) ?></span></td>
                    <td class="fw-bold text-success"><?= rupiah($p['jml_pembayaran']) ?></td>
                    <td><span class="badge bg-primary"><?= h($p['status_reservasi']) ?></span></td>
                    <td class="text-end">
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pembayaran #<?= (int)$p['id_bayar'] ?>?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_bayar" value="<?= (int)$p['id_bayar'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Hapus Pembayaran"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
