<?php
// Konfigurasi Koneksi Database MySQL (PDO)
// Sesuaikan dengan pengaturan Laragon / XAMPP Anda
$host = 'localhost';
$port = '3306';
$dbname = 'kelompok4_reservasihotel_kayutangi';
$username = 'root';
$password = ''; // Default Laragon & XAMPP biasanya kosong

$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '3306';
$dbname   = getenv('DB_NAME') ?: 'defaultdb';
$username = getenv('DB_USER') ?: 'avnadmin';
$password = getenv('DB_PASS') ?: '';


try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;max-width:600px;margin:40px auto;padding:20px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;'>
        <h3>Koneksi Database Gagal</h3>
        <p>Pastikan MySQL sudah berjalan dan database <strong>$dbname</strong> sudah di-import di phpMyAdmin.</p>
        <small>Detail error: " . htmlspecialchars($e->getMessage()) . "</small>
    </div>");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function generate_next_id(PDO $pdo, string $table, string $column, string $prefix, int $pad = 2): string {
    $stmt = $pdo->query("SELECT `$column` FROM `$table` ORDER BY LENGTH(`$column`) DESC, `$column` DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    if (!$last) {
        return $prefix . str_pad('1', $pad, '0', STR_PAD_LEFT);
    }
    $num = (int)preg_replace('/\D/', '', $last);
    return $prefix . str_pad((string)($num + 1), $pad, '0', STR_PAD_LEFT);
}
