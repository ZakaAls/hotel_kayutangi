<?php
require_once 'config/koneksi.php';
$page_title = 'Kamar & Tipe Kamar';
$page_subtitle = 'Manajemen unit kamar, tipe kamar, harga, dan fasilitas';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah_kamar') {
            $stmt = $pdo->prepare("INSERT INTO kamar (id_kamar, id_reservasi, id_tipe, nomor_kamar, lantai, status_kamar) VALUES (?, NULL, ?, ?, ?, ?)");
            $stmt->execute([
                trim($_POST['id_kamar']),
                (int)$_POST['id_tipe'],
                trim($_POST['nomor_kamar']),
                trim($_POST['lantai']),
                $_POST['status_kamar']
            ]);
            set_flash('success', 'Kamar berhasil ditambahkan.');
        } elseif ($aksi === 'ubah_status') {
            $stmt = $pdo->prepare("UPDATE kamar SET status_kamar = ? WHERE id_kamar = ?");
            $stmt->execute([$_POST['status_kamar'], $_POST['id_kamar']]);
            set_flash('success', 'Status kamar berhasil diperbarui.');
        } elseif ($aksi === 'hapus_kamar') {
            $stmt = $pdo->prepare("DELETE FROM kamar WHERE id_kamar = ?");
            $stmt->execute([$_POST['id_kamar']]);
            set_flash('success', 'Data kamar berhasil dihapus.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal: ' . $e->getMessage());
    }
    header('Location: kamar.php');
    exit;
}

$kamar_list = $pdo->query("
    SELECT k.*, tk.nama_tipe, tk.harga_per_malam, tk.kapasitas_kamar
    FROM kamar k
    JOIN tipe_kamar tk ON k.id_tipe = tk.id_tipe
    ORDER BY k.nomor_kamar
")->fetchAll();

$tipe_list = $pdo->query("
    SELECT tk.*, GROUP_CONCAT(f.nama_fasilitas_hotel SEPARATOR ', ') AS daftar_fasilitas
    FROM tipe_kamar tk
    LEFT JOIN menyediakan m ON tk.id_tipe = m.id_tipe
    LEFT JOIN fasilitas f ON m.id_fasilitas = f.id_fasilitas
    GROUP BY tk.id_tipe
    ORDER BY tk.id_tipe
")->fetchAll();

$next_kamar = generate_next_id($pdo, 'kamar', 'id_kamar', 'KMR', 2);

include 'includes/header.php';
?>

<div class="d-flex justify-content-end mb-3">
    <button class="btn btn-warning text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKamar">
        <i class="bi bi-plus-lg me-1"></i> Tambah Unit Kamar
    </button>
</div>

<div class="card p-3 mb-4">
    <h6 class="fw-bold mb-3">Daftar Unit Kamar</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Kamar</th>
                    <th>No. Kamar</th>
                    <th>Lantai</th>
                    <th>Tipe Kamar</th>
                    <th>Harga / Malam</th>
                    <th>Reservasi Terkait</th>
                    <th>Status</th>
                    <th class="text-end">Ubah Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kamar_list as $k): ?>
                <tr>
                    <td class="fw-semibold"><?= h($k['id_kamar']) ?></td>
                    <td><span class="badge badge-room"><?= h($k['nomor_kamar']) ?></span></td>
                    <td>Lantai <?= h($k['lantai']) ?></td>
                    <td><?= h($k['nama_tipe']) ?> (<?= (int)$k['kapasitas_kamar'] ?> org)</td>
                    <td><?= rupiah($k['harga_per_malam']) ?></td>
                    <td><?= $k['id_reservasi'] ? '<code>' . h($k['id_reservasi']) . '</code>' : '-' ?></td>
                    <td>
                        <span class="badge <?= trim($k['status_kamar']) === 'Tersedia' ? 'bg-success' : 'bg-danger' ?>">
                            <?= h($k['status_kamar']) ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <form method="POST" class="d-inline-flex gap-1">
                            <input type="hidden" name="aksi" value="ubah_status">
                            <input type="hidden" name="id_kamar" value="<?= h($k['id_kamar']) ?>">
                            <select name="status_kamar" class="form-select form-select-sm" style="width:120px;">
                                <option value="Tersedia" <?= trim($k['status_kamar']) === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="Terisi" <?= trim($k['status_kamar']) === 'Terisi' ? 'selected' : '' ?>>Terisi</option>
                                <option value="Perawatan" <?= trim($k['status_kamar']) === 'Perawatan' ? 'selected' : '' ?>>Perawatan</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Simpan</button>
                        </form>
                        <form method="POST" class="d-inline ms-1" onsubmit="return confirm('Hapus kamar <?= h($k['nomor_kamar']) ?>?')">
                            <input type="hidden" name="aksi" value="hapus_kamar">
                            <input type="hidden" name="id_kamar" value="<?= h($k['id_kamar']) ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Hapus Kamar"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card p-3">
    <h6 class="fw-bold mb-3">Tipe Kamar & Fasilitas</h6>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead>
                <tr>
                    <th>ID Tipe</th>
                    <th>Nama Tipe</th>
                    <th>Harga / Malam</th>
                    <th>Kapasitas</th>
                    <th>Deskripsi</th>
                    <th>Fasilitas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tipe_list as $tp): ?>
                <tr>
                    <td><?= (int)$tp['id_tipe'] ?></td>
                    <td class="fw-semibold"><?= h($tp['nama_tipe']) ?></td>
                    <td><?= rupiah($tp['harga_per_malam']) ?></td>
                    <td><?= (int)$tp['kapasitas_kamar'] ?> Tamu</td>
                    <td class="small"><?= h($tp['deskripsi_kamar']) ?></td>
                    <td class="small text-muted"><?= h($tp['daftar_fasilitas'] ?: '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalTambahKamar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kamar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah_kamar">
                <div class="mb-2"><label class="form-label">ID Kamar</label><input type="text" name="id_kamar" class="form-control" value="<?= h($next_kamar) ?>" required></div>
                <div class="mb-2">
                    <label class="form-label">Tipe Kamar</label>
                    <select name="id_tipe" class="form-select" required>
                        <?php foreach ($tipe_list as $tp): ?>
                            <option value="<?= (int)$tp['id_tipe'] ?>"><?= h($tp['nama_tipe']) ?> — <?= rupiah($tp['harga_per_malam']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label">Nomor Kamar</label><input type="text" name="nomor_kamar" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Lantai</label><input type="text" name="lantai" class="form-control" required></div>
                <div class="mb-2">
                    <label class="form-label">Status Awal</label>
                    <select name="status_kamar" class="form-select">
                        <option value="Tersedia">Tersedia</option>
                        <option value="Perawatan">Perawatan</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
