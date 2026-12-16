<?php
chdir(__DIR__ . '/..');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = ltrim($path, '/');
if ($file === '') {
    $file = 'index.php';
}

$allowed = [
    'index.php', 'reservasi.php', 'kamar.php', 'tamu.php',
    'pembayaran.php', 'layanan.php', 'karyawan.php', 'laporan.php'
];

if (in_array($file, $allowed, true) && file_exists($file)) {
    $_SERVER['PHP_SELF'] = '/' . $file;
    require $file;
} else {
    http_response_code(404);
    echo 'Halaman tidak ditemukan.';
}