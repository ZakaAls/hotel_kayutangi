<?php
$current_page = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($page_title ?? 'Hotel Kayutangi') ?> — Sistem Reservasi Hotel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-cream: #FAF7F5;
            --surface: #FFFFFF;
            --border-soft: #EAE0DC;
            --burgundy: #521E26;
            --burgundy-dark: #3C141A;
            --burgundy-soft: #FBF3F2;
            --rose-gold: #D4A594;
            --rose-gold-dark: #BC8673;
            --ink: #382A2C;
            --muted-ink: #7A6B6D;
        }
        body {
            background-color: var(--bg-cream);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            color: var(--ink);
        }
        h1, h2, h3, h4, .font-luxury {
            font-family: 'Playfair Display', Georgia, serif;
            color: var(--burgundy);
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, #562029 0%, #451820 100%);
            color: #F2E6E4;
            box-shadow: 4px 0 24px rgba(56, 20, 26, 0.12);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
        }
        .sidebar-brand {
            padding: 1.5rem 1.35rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-brand .brand-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(212, 165, 148, 0.35);
            color: #F3D6CC;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
        }
        .sidebar-brand h5 {
            font-family: 'Playfair Display', Georgia, serif;
            color: #FFFFFF;
            margin: 0;
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: 0.2px;
        }
        .sidebar-brand small {
            color: #E3BEB2;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.9px;
            text-transform: uppercase;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.78);
            padding: 0.7rem 1.15rem;
            border-radius: 10px;
            margin: 0.18rem 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .sidebar .nav-link i {
            font-size: 1.05rem;
            color: #D8B4AA;
            transition: color 0.2s ease;
        }
        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #FFFFFF;
        }
        .sidebar .nav-link:hover i {
            color: #FFFFFF;
        }
        .sidebar .nav-link.active {
            background: linear-gradient(135deg, #DDB2A2 0%, #C7927F 100%);
            color: #FFFFFF;
            font-weight: 600;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
        }
        .sidebar .nav-link.active i {
            color: #FFFFFF;
        }
        .main-content {
            margin-left: 260px;
            padding: 1.75rem 2.25rem;
        }
        .topbar-date {
            background: var(--surface);
            border: 1px solid var(--border-soft);
            color: var(--ink);
            border-radius: 999px;
            padding: 0.5rem 1rem;
            font-size: 0.84rem;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(82, 30, 38, 0.04);
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(82, 30, 38, 0.04);
        }
        .stat-card {
            border-left: 4px solid var(--burgundy);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(82, 30, 38, 0.08);
        }
        .stat-card .fs-3, .stat-card .fs-4 {
            color: var(--burgundy);
        }
        .table thead th {
            background-color: #F5EFEA;
            color: #6B5B5D;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px solid var(--border-soft);
            padding-top: 0.85rem;
            padding-bottom: 0.85rem;
        }
        .table tbody td {
            border-color: #F2EAE7;
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
        }
        .btn-warning, .btn-luxury {
            background: var(--burgundy);
            border: none;
            color: #FFFFFF !important;
            font-weight: 600;
            border-radius: 9px;
            box-shadow: 0 3px 10px rgba(82, 30, 38, 0.22);
            transition: all 0.2s ease;
        }
        .btn-warning:hover, .btn-luxury:hover {
            background: var(--burgundy-dark);
            box-shadow: 0 5px 14px rgba(82, 30, 38, 0.32);
            color: #FFFFFF !important;
        }
        .btn-outline-primary {
            color: var(--burgundy);
            border-color: #D5C2C4;
        }
        .btn-outline-primary:hover {
            background-color: var(--burgundy);
            border-color: var(--burgundy);
            color: #FFFFFF;
        }
        .text-warning {
            color: #9E6857 !important;
        }
        .text-primary {
            color: var(--burgundy) !important;
        }
        .badge-room {
            background-color: var(--burgundy-soft);
            color: var(--burgundy);
            border: 1px solid #DFC8CA;
            font-weight: 600;
            padding: 0.38em 0.7em;
            border-radius: 6px;
        }
        .alert-info-luxury {
            background-color: #FBF3F2;
            border: 1px solid #E8D2CF;
            color: #4E2A2E;
            border-radius: 10px;
        }
        /* Status badges matching luxury burgundy-blush palette */
        .badge-status-dipesan { background-color: #F4D58D; color: #5C4304; }
        .badge-status-dikonfirmasi { background-color: #C3D9E8; color: #1E3F56; }
        .badge-status-checkin { background-color: #9E4B63; color: #FFFFFF; }
        .badge-status-selesai { background-color: #5A9E78; color: #FFFFFF; }
        .badge-status-batal { background-color: #8E7F81; color: #FFFFFF; }
        code {
            color: #7A3B44;
            background: #F7EFEA;
            padding: 0.15em 0.4em;
            border-radius: 4px;
        }
        .modal-content {
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(56, 20, 26, 0.16);
        }
        .modal-header {
            background: #FAF7F5;
            border-bottom: 1px solid var(--border-soft);
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
                padding: 1.15rem;
            }
        }
    </style>
</head>
<body>
<div class="sidebar d-flex flex-column">
    <div class="sidebar-brand d-flex align-items-center gap-3">
        <span class="brand-icon"><i class="bi bi-gem"></i></span>
        <div>
            <h5>Hotel Kayutangi</h5>
            <small>Hospitality Suite</small>
        </div>
    </div>
    <nav class="nav flex-column py-3">
        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a class="nav-link <?= $current_page === 'reservasi.php' ? 'active' : '' ?>" href="reservasi.php">
            <i class="bi bi-calendar-check"></i> Reservasi
        </a>
        <a class="nav-link <?= $current_page === 'kamar.php' ? 'active' : '' ?>" href="kamar.php">
            <i class="bi bi-door-open"></i> Kamar & Tipe
        </a>
        <a class="nav-link <?= $current_page === 'tamu.php' ? 'active' : '' ?>" href="tamu.php">
            <i class="bi bi-people"></i> Data Tamu
        </a>
        <a class="nav-link <?= $current_page === 'pembayaran.php' ? 'active' : '' ?>" href="pembayaran.php">
            <i class="bi bi-credit-card"></i> Pembayaran
        </a>
        <a class="nav-link <?= $current_page === 'layanan.php' ? 'active' : '' ?>" href="layanan.php">
            <i class="bi bi-cup-hot"></i> Layanan & Fasilitas
        </a>
        <a class="nav-link <?= $current_page === 'karyawan.php' ? 'active' : '' ?>" href="karyawan.php">
            <i class="bi bi-person-badge"></i> Karyawan
        </a>
        <a class="nav-link <?= $current_page === 'laporan.php' ? 'active' : '' ?>" href="laporan.php">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan & Log
        </a>
    </nav>
    <div class="mt-auto p-3 border-top small" style="border-color: rgba(255,255,255,0.12) !important; color: #DFC3BC;">
        <div class="fw-semibold" style="font-size:0.72rem; letter-spacing:0.6px; text-transform:uppercase; color:#E8C8BE;">Database Aktif</div>
        <div class="text-truncate" style="font-size:0.78rem;">kelompok4_reservasihotel_kayutangi</div>
    </div>
</div>

<div class="main-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-2 border-bottom" style="border-color: var(--border-soft) !important;">
        <div>
            <h3 class="fw-bold mb-1"><?= h($page_title ?? 'Dashboard') ?></h3>
            <?php if (!empty($page_subtitle)): ?>
                <p class="small mb-0" style="color: var(--muted-ink);"><?= h($page_subtitle) ?></p>
            <?php endif; ?>
        </div>
        <span class="topbar-date">
            <i class="bi bi-calendar3 me-1 text-warning"></i> <?= date('d M Y') ?>
        </span>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
