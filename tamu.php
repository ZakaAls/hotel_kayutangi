<?php
require_once 'config/koneksi.php';
$page_title = 'Data Tamu';
$page_subtitle = 'Kelola data tamu hotel (CRUD tabel tamu)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO tamu (kode_tamu, nama_lengkap, no_ktp_tamu, no_telp_tamu, email_tamu, alamat_tamu) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['kode_tamu']),
                trim($_POST['nama_lengkap']),
                trim($_POST['no_ktp_tamu']),
                trim($_POST['no_telp_tamu']),
                trim($_POST['email_tamu']),
                trim($_POST['alamat_tamu']),
            ]);
            set_flash('success', 'Data tamu berhasil ditambahkan.');
        } elseif ($aksi === 'edit') {
            $stmt = $pdo->prepare("UPDATE tamu SET nama_lengkap=?, no_ktp_tamu=?, no_telp_tamu=?, email_tamu=?, alamat_tamu=? WHERE kode_tamu=?");
            $stmt->execute([
                trim($_POST['nama_lengkap']),
                trim($_POST['no_ktp_tamu']),
                trim($_POST['no_telp_tamu']),
                trim($_POST['email_tamu']),
                trim($_POST['alamat_tamu']),
                trim($_POST['kode_tamu']),
            ]);
            set_flash('success', 'Data tamu berhasil diperbarui.');
        } elseif ($aksi === 'hapus') {
            $stmt = $pdo->prepare("DELETE FROM tamu WHERE kode_tamu=?");
            $stmt->execute([$_POST['kode_tamu']]);
            set_flash('success', 'Data tamu berhasil dihapus.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: tamu.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT * FROM tamu WHERE nama_lengkap LIKE ? OR kode_tamu LIKE ? OR no_ktp_tamu LIKE ? ORDER BY kode_tamu");
    $like = "%$q%";
    $stmt->execute([$like, $like, $like]);
    $tamu_list = $stmt->fetchAll();
} else {
    $tamu_list = $pdo->query("SELECT * FROM tamu ORDER BY kode_tamu")->fetchAll();
}
$next_kode = generate_next_id($pdo, 'tamu', 'kode_tamu', 'TMU', 2);

include 'includes/header.php';
?>

<div class="card p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control" placeholder="Cari nama / kode / KTP..." value="<?= h($q) ?>">
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            <?php if ($q !== ''): ?><a href="tamu.php" class="btn btn-outline-danger">Reset</a><?php endif; ?>
        </form>
        <button class="btn btn-warning text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahTamu">
            <i class="bi bi-plus-lg me-1"></i> Tambah Tamu
        </button>
    </div>
</div>

<div class="card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Lengkap</th>
                    <th>No. KTP</th>
                    <th>No. Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tamu_list as $t): ?>
                <tr>
                    <td class="fw-semibold"><?= h($t['kode_tamu']) ?></td>
                    <td><?= h($t['nama_lengkap']) ?></td>
                    <td><code><?= h($t['no_ktp_tamu']) ?></code></td>
                    <td><?= h($t['no_telp_tamu']) ?></td>
                    <td><?= h($t['email_tamu']) ?></td>
                    <td class="small"><?= h($t['alamat_tamu']) ?></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEdit<?= h($t['kode_tamu']) ?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus tamu <?= h($t['nama_lengkap']) ?>?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="kode_tamu" value="<?= h($t['kode_tamu']) ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="modalEdit<?= h($t['kode_tamu']) ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Tamu — <?= h($t['kode_tamu']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="aksi" value="edit">
                                <input type="hidden" name="kode_tamu" value="<?= h($t['kode_tamu']) ?>">
                                <div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" value="<?= h($t['nama_lengkap']) ?>" required></div>
                                <div class="mb-2"><label class="form-label">No. KTP</label><input type="text" name="no_ktp_tamu" class="form-control" value="<?= h($t['no_ktp_tamu']) ?>" required></div>
                                <div class="mb-2"><label class="form-label">No. Telepon</label><input type="text" name="no_telp_tamu" class="form-control" value="<?= h($t['no_telp_tamu']) ?>" required></div>
                                <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email_tamu" class="form-control" value="<?= h($t['email_tamu']) ?>"></div>
                                <div class="mb-2"><label class="form-label">Alamat</label><textarea name="alamat_tamu" class="form-control" rows="2"><?= h($t['alamat_tamu']) ?></textarea></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahTamu" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Tamu Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah">
                <div class="mb-2"><label class="form-label">Kode Tamu</label><input type="text" name="kode_tamu" class="form-control" value="<?= h($next_kode) ?>" required></div>
                <div class="mb-2"><label class="form-label">Nama Lengkap</label><input type="text" name="nama_lengkap" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">No. KTP</label><input type="text" name="no_ktp_tamu" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">No. Telepon</label><input type="text" name="no_telp_tamu" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email_tamu" class="form-control"></div>
                <div class="mb-2"><label class="form-label">Alamat</label><textarea name="alamat_tamu" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
