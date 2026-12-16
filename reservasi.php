<?php
require_once 'config/koneksi.php';
$page_title = 'Manajemen Reservasi';
$page_subtitle = 'Buat reservasi, ubah status (Check-In / Check-Out / Batal), dan hitung tagihan otomatis';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah') {
            $pdo->beginTransaction();
            $id_rsv = trim($_POST['id_reservasi']);
            $stmt = $pdo->prepare("INSERT INTO reservasi (id_reservasi, kode_tamu, id_karyawan, tgl_reservasi, tgl_checkin, tgl_checkout, status_reservasi) VALUES (?, ?, ?, CURDATE(), ?, ?, ?)");
            $stmt->execute([
                $id_rsv,
                $_POST['kode_tamu'],
                $_POST['id_karyawan'],
                $_POST['tgl_checkin'],
                $_POST['tgl_checkout'],
                $_POST['status_reservasi']
            ]);

            // Kaitkan kamar ke reservasi & ubah status kamar menjadi Terisi
            if (!empty($_POST['id_kamar'])) {
                $stmtK = $pdo->prepare("UPDATE kamar SET id_reservasi = ?, status_kamar = 'Terisi' WHERE id_kamar = ?");
                $stmtK->execute([$id_rsv, $_POST['id_kamar']]);
            }

            // Tambahkan layanan jika dipilih
            if (!empty($_POST['layanan_ids']) && is_array($_POST['layanan_ids'])) {
                $stmtL = $pdo->prepare("INSERT INTO memakai (id_layanan, id_reservasi) VALUES (?, ?)");
                foreach ($_POST['layanan_ids'] as $id_lay) {
                    $stmtL->execute([$id_lay, $id_rsv]);
                }
            }

            $pdo->commit();
            set_flash('success', "Reservasi $id_rsv berhasil dibuat.");
        } elseif ($aksi === 'ubah_status') {
            $stmt = $pdo->prepare("UPDATE reservasi SET status_reservasi = ? WHERE id_reservasi = ?");
            $stmt->execute([$_POST['status_reservasi'], $_POST['id_reservasi']]);
            set_flash('success', "Status reservasi {$_POST['id_reservasi']} diubah menjadi {$_POST['status_reservasi']} (Trigger log & kamar dijalankan otomatis).");
        } elseif ($aksi === 'tambah_layanan') {
            $stmt = $pdo->prepare("INSERT IGNORE INTO memakai (id_layanan, id_reservasi) VALUES (?, ?)");
            $stmt->execute([$_POST['id_layanan'], $_POST['id_reservasi']]);
            set_flash('success', "Layanan berhasil ditambahkan ke reservasi {$_POST['id_reservasi']}.");
        } elseif ($aksi === 'hapus') {
            $id_rsv = $_POST['id_reservasi'];
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE kamar SET id_reservasi = NULL, status_kamar = 'Tersedia' WHERE id_reservasi = ?")->execute([$id_rsv]);
            $pdo->prepare("DELETE FROM memakai WHERE id_reservasi = ?")->execute([$id_rsv]);
            $pdo->prepare("DELETE FROM pembayaran WHERE id_reservasi = ?")->execute([$id_rsv]);
            $pdo->prepare("DELETE FROM reservasi WHERE id_reservasi = ?")->execute([$id_rsv]);
            $pdo->commit();
            set_flash('success', "Reservasi $id_rsv berhasil dihapus dan kamar terkait dikembalikan menjadi Tersedia.");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Error Database: ' . $e->getMessage());
    }
    header('Location: reservasi.php');
    exit;
}

// Query memakai Stored Functions: fn_lama_menginap, fn_total_biaya_layanan, fn_total_tagihan_reservasi
$reservasi_list = $pdo->query("
    SELECT r.*, t.nama_lengkap, kr.nama_karyawan,
           k.nomor_kamar,
           fn_lama_menginap(r.id_reservasi) AS lama_malam,
           fn_total_biaya_layanan(r.id_reservasi) AS biaya_layanan,
           fn_total_tagihan_reservasi(r.id_reservasi) AS total_tagihan
    FROM reservasi r
    JOIN tamu t ON r.kode_tamu = t.kode_tamu
    JOIN karyawan kr ON r.id_karyawan = kr.id_karyawan
    LEFT JOIN kamar k ON k.id_reservasi = r.id_reservasi
    ORDER BY r.id_reservasi DESC
")->fetchAll();

$tamu_list = $pdo->query("SELECT kode_tamu, nama_lengkap FROM tamu ORDER BY nama_lengkap")->fetchAll();
$karyawan_list = $pdo->query("SELECT id_karyawan, nama_karyawan, jabatan_karyawan FROM karyawan ORDER BY nama_karyawan")->fetchAll();
$kamar_tersedia = $pdo->query("
    SELECT k.id_kamar, k.nomor_kamar, tk.nama_tipe, tk.harga_per_malam
    FROM kamar k JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
    WHERE k.status_kamar = 'Tersedia'
    ORDER BY k.nomor_kamar
")->fetchAll();
$layanan_list = $pdo->query("SELECT * FROM layanan ORDER BY nama_layanan")->fetchAll();
$next_rsv = generate_next_id($pdo, 'reservasi', 'id_reservasi', 'RSV', 2);

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="small text-muted">
        <i class="bi bi-lightning-charge text-warning"></i>
        Menggunakan <code>fn_lama_menginap()</code>, <code>fn_total_biaya_layanan()</code>, <code>fn_total_tagihan_reservasi()</code>, serta trigger validasi tanggal, auto checkout, auto batal, dan log aktivitas.
    </div>
    <button class="btn btn-warning text-white fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTambahReservasi">
        <i class="bi bi-plus-lg me-1"></i> Buat Reservasi
    </button>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tamu & Petugas</th>
                    <th>Kamar</th>
                    <th>Check-in / Out</th>
                    <th>Lama</th>
                    <th>Layanan</th>
                    <th>Total Tagihan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservasi_list as $r): ?>
                <tr>
                    <td class="fw-bold"><?= h($r['id_reservasi']) ?></td>
                    <td>
                        <div class="fw-semibold"><?= h($r['nama_lengkap']) ?></div>
                        <div class="small text-muted">Petugas: <?= h($r['nama_karyawan']) ?></div>
                    </td>
                    <td><?= $r['nomor_kamar'] ? '<span class="badge badge-room">' . h($r['nomor_kamar']) . '</span>' : '-' ?></td>
                    <td class="small">
                        <div>In: <?= h($r['tgl_checkin']) ?></div>
                        <div>Out: <?= h($r['tgl_checkout']) ?></div>
                    </td>
                    <td><?= (int)$r['lama_malam'] ?> malam</td>
                    <td><?= rupiah($r['biaya_layanan']) ?></td>
                    <td class="fw-bold text-primary"><?= rupiah($r['total_tagihan']) ?></td>
                    <td>
                        <?php
                        $st = trim($r['status_reservasi']);
                        $badge = match($st) {
                            'Selesai', 'Lunas' => 'badge-status-selesai',
                            'Checkin' => 'badge-status-checkin',
                            'Dikonfirmasi' => 'badge-status-dikonfirmasi',
                            'Batal', 'Check-Out' => 'badge-status-batal',
                            default => 'badge-status-dipesan',
                        };
                        ?>
                        <span class="badge <?= $badge ?>"><?= h($st) ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <form method="POST" class="d-inline-flex gap-1 mb-1">
                            <input type="hidden" name="aksi" value="ubah_status">
                            <input type="hidden" name="id_reservasi" value="<?= h($r['id_reservasi']) ?>">
                            <select name="status_reservasi" class="form-select form-select-sm" style="width:130px;">
                                <?php foreach (['Dipesan','Dikonfirmasi','Checkin','Check-Out','Lunas','Selesai','Batal'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= $st === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" title="Update Status">OK</button>
                        </form>
                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalLay<?= h($r['id_reservasi']) ?>" title="Tambah Layanan">
                            <i class="bi bi-plus-circle"></i>
                        </button>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus reservasi <?= h($r['id_reservasi']) ?> beserta pembayaran & layanan terkait?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_reservasi" value="<?= h($r['id_reservasi']) ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Hapus Reservasi"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="modalLay<?= h($r['id_reservasi']) ?>" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" class="modal-content">
                            <div class="modal-header">
                                <h6 class="modal-title">Tambah Layanan (<?= h($r['id_reservasi']) ?>)</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="aksi" value="tambah_layanan">
                                <input type="hidden" name="id_reservasi" value="<?= h($r['id_reservasi']) ?>">
                                <select name="id_layanan" class="form-select" required>
                                    <?php foreach ($layanan_list as $lay): ?>
                                        <option value="<?= h($lay['id_layanan']) ?>"><?= h($lay['nama_layanan']) ?> (<?= rupiah($lay['harga']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" class="btn btn-warning text-white btn-sm">Tambahkan</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahReservasi" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buat Reservasi Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">ID Reservasi</label>
                        <input type="text" name="id_reservasi" class="form-control" value="<?= h($next_rsv) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tamu</label>
                        <select name="kode_tamu" class="form-select" required>
                            <?php foreach ($tamu_list as $tm): ?>
                                <option value="<?= h($tm['kode_tamu']) ?>"><?= h($tm['nama_lengkap']) ?> (<?= h($tm['kode_tamu']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Petugas / Karyawan</label>
                        <select name="id_karyawan" class="form-select" required>
                            <?php foreach ($karyawan_list as $kr): ?>
                                <option value="<?= h($kr['id_karyawan']) ?>"><?= h($kr['nama_karyawan']) ?> — <?= h($kr['jabatan_karyawan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pilih Kamar Tersedia</label>
                        <select name="id_kamar" class="form-select" required>
                            <?php if (empty($kamar_tersedia)): ?>
                                <option value="">Tidak ada kamar tersedia</option>
                            <?php else: ?>
                                <?php foreach ($kamar_tersedia as $km): ?>
                                    <option value="<?= h($km['id_kamar']) ?>">No. <?= h($km['nomor_kamar']) ?> — <?= h($km['nama_tipe']) ?> (<?= rupiah($km['harga_per_malam']) ?>/malam)</option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status Awal</label>
                        <select name="status_reservasi" class="form-select">
                            <option value="Dipesan">Dipesan</option>
                            <option value="Dikonfirmasi">Dikonfirmasi</option>
                            <option value="Checkin">Checkin</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Check-In</label>
                        <input type="date" name="tgl_checkin" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Check-Out</label>
                        <input type="date" name="tgl_checkout" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        <div class="form-text">Trigger <code>trg_validasi_tanggal_reservasi</code> menolak jika Check-Out &le; Check-In.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Layanan Tambahan (Opsional)</label>
                        <div class="row g-2">
                            <?php foreach ($layanan_list as $lay): ?>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="layanan_ids[]" value="<?= h($lay['id_layanan']) ?>" id="lay<?= h($lay['id_layanan']) ?>">
                                    <label class="form-check-label small" for="lay<?= h($lay['id_layanan']) ?>">
                                        <?= h($lay['nama_layanan']) ?> (<?= rupiah($lay['harga']) ?>)
                                    </label>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-white fw-semibold">Simpan Reservasi</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
