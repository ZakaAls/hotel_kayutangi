<?php
require_once 'config/koneksi.php';
$page_title = 'Layanan & Fasilitas';
$page_subtitle = 'Daftar layanan tambahan tamu dan fasilitas hotel';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'tambah_layanan') {
            $stmt = $pdo->prepare("INSERT INTO layanan (id_layanan, nama_layanan, harga) VALUES (?, ?, ?)");
            $stmt->execute([trim($_POST['id_layanan']), trim($_POST['nama_layanan']), (int)$_POST['harga']]);
            set_flash('success', 'Layanan baru berhasil ditambahkan.');
        } elseif ($aksi === 'hapus_layanan') {
            $stmt = $pdo->prepare("DELETE FROM layanan WHERE id_layanan = ?");
            $stmt->execute([$_POST['id_layanan']]);
            set_flash('success', 'Layanan berhasil dihapus.');
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal: ' . $e->getMessage());
    }
    header('Location: layanan.php');
    exit;
}

$layanan_list = $pdo->query("SELECT * FROM layanan ORDER BY id_layanan")->fetchAll();
$fasilitas_list = $pdo->query("SELECT * FROM fasilitas ORDER BY id_fasilitas")->fetchAll();
$next_lyn = generate_next_id($pdo, 'layanan', 'id_layanan', 'LYN', 2);

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Layanan Tambahan Hotel</h6>
                <button class="btn btn-sm btn-warning text-white" data-bs-toggle="modal" data-bs-target="#modalTambahLayanan">
                    <i class="bi bi-plus-lg"></i> Tambah Layanan
                </button>
            </div>
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Layanan</th>
                        <th class="text-end">Harga</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($layanan_list as $l): ?>
                    <tr>
                        <td class="fw-semibold"><?= h($l['id_layanan']) ?></td>
                        <td><?= h($l['nama_layanan']) ?></td>
                        <td class="text-end fw-semibold"><?= rupiah($l['harga']) ?></td>
                        <td class="text-end">
                            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus layanan <?= h($l['nama_layanan']) ?>?')">
                                <input type="hidden" name="aksi" value="hapus_layanan">
                                <input type="hidden" name="id_layanan" value="<?= h($l['id_layanan']) ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Hapus Layanan"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card p-3">
            <h6 class="fw-bold mb-3">Fasilitas Hotel</h6>
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Fasilitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fasilitas_list as $f): ?>
                    <tr>
                        <td class="fw-semibold"><?= h($f['id_fasilitas']) ?></td>
                        <td><?= h($f['nama_fasilitas_hotel']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahLayanan" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Layanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="aksi" value="tambah_layanan">
                <div class="mb-2"><label class="form-label">ID Layanan</label><input type="text" name="id_layanan" class="form-control" value="<?= h($next_lyn) ?>" required></div>
                <div class="mb-2"><label class="form-label">Nama Layanan</label><input type="text" name="nama_layanan" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Harga (Rp)</label><input type="number" name="harga" class="form-control" min="0" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
