<?php
require_once 'config/koneksi.php';
$page_title = 'Data Karyawan';
$page_subtitle = 'Daftar petugas hotel & cek riwayat reservasi per karyawan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO karyawan (id_karyawan, nama_karyawan, jabatan_karyawan, no_telp_karyawan) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['id_karyawan']), trim($_POST['nama_karyawan']), trim($_POST['jabatan_karyawan']), trim($_POST['no_telp_karyawan'])]);
            set_flash('success', 'Karyawan berhasil ditambahkan.');
        } elseif ($aksi === 'hapus') {
            $stmt = $pdo->prepare("DELETE FROM karyawan WHERE id_karyawan = ?");
            $stmt->execute([$_POST['id_karyawan']]);
            set_flash('success', 'Data karyawan berhasil dihapus.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal: ' . $e->getMessage());
    }
    header('Location: karyawan.php');
    exit;
}

$karyawan_list = $pdo->query("SELECT * FROM karyawan ORDER BY id_karyawan")->fetchAll();
$next_kry = generate_next_id($pdo, 'karyawan', 'id_karyawan', 'KRY', 2);

$filter_kry = $_GET['id_karyawan'] ?? '';
$rsv_karyawan = [];
if ($filter_kry !== '') {
    $stmt = $pdo->prepare("CALL sp_reservasi_by_karyawan(?)");
    $stmt->execute([$filter_kry]);
    $rsv_karyawan = $stmt->fetchAll();
    $stmt->closeCursor();
}

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Daftar Karyawan</h6>
                <button class="btn btn-sm btn-warning text-white" data-bs-toggle="modal" data-bs-target="#modalTambahKaryawan">
                    <i class="bi bi-plus-lg"></i> Tambah Karyawan
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Jabatan</th>
                            <th>No. Telepon</th>
                            <th class="text-end">Cek Tugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($karyawan_list as $kr): ?>
                        <tr>
                            <td class="fw-semibold"><?= h($kr['id_karyawan']) ?></td>
                            <td><?= h($kr['nama_karyawan']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= h($kr['jabatan_karyawan']) ?></span></td>
                            <td><?= h($kr['no_telp_karyawan']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="?id_karyawan=<?= h($kr['id_karyawan']) ?>" class="btn btn-sm btn-outline-primary">Lihat Reservasi</a>
                                <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Hapus karyawan <?= h($kr['nama_karyawan']) ?>?')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_karyawan" value="<?= h($kr['id_karyawan']) ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus Karyawan"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card p-3">
            <h6 class="fw-bold mb-3">Reservasi per Karyawan (<code>sp_reservasi_by_karyawan</code>)</h6>
            <?php if ($filter_kry === ''): ?>
                <p class="text-muted small mb-0">Klik tombol <strong>Lihat Reservasi</strong> pada salah satu karyawan untuk menampilkan data dari Stored Procedure <code>sp_reservasi_by_karyawan</code>.</p>
            <?php elseif (empty($rsv_karyawan)): ?>
                <div class="alert alert-secondary small mb-0">Karyawan <strong><?= h($filter_kry) ?></strong> belum menangani reservasi.</div>
            <?php else: ?>
                <div class="small text-muted mb-2">Menampilkan hasil untuk <strong><?= h($filter_kry) ?></strong>:</div>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($rsv_karyawan as $rk): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="fw-bold"><?= h($rk['id_reservasi']) ?></span> — <?= h($rk['nama_tamu']) ?>
                            <div class="text-muted"><?= h($rk['tgl_checkin']) ?> s/d <?= h($rk['tgl_checkout']) ?></div>
                        </div>
                        <span class="badge bg-primary"><?= h($rk['status_reservasi']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahKaryawan" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Karyawan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-2"><label class="form-label">ID Karyawan</label><input type="text" name="id_karyawan" class="form-control" value="<?= h($next_kry) ?>" required></div>
                <div class="mb-2"><label class="form-label">Nama Karyawan</label><input type="text" name="nama_karyawan" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Jabatan</label><input type="text" name="jabatan_karyawan" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">No. Telepon</label><input type="text" name="no_telp_karyawan" class="form-control" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
