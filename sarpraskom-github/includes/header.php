<?php
$page = basename($_SERVER['PHP_SELF']);
$authUser = function_exists('current_user') ? current_user() : null;
$isAdminRole = function_exists('is_admin') && is_admin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SarPraskom UPI — Sistem Peminjaman &amp; Kerusakan Alat Pilkom</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bg-orb bg-orb-1" aria-hidden="true"></div>
<div class="bg-orb bg-orb-2" aria-hidden="true"></div>

<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">
            <div class="brand-logos" title="Universitas Pendidikan Indonesia &amp; KEMAKOM">
                <img src="assets/img/logo-upi.jpg" alt="Logo UPI" class="brand-logo-img">
                <span class="logo-divider" aria-hidden="true"></span>
                <img src="assets/img/logo-kemakom.jpg" alt="Logo KEMAKOM UPI" class="brand-logo-img">
            </div>
            <div class="brand-text">
                <span class="brand-title">SarPraskom</span>
                <span class="brand-sub">Universitas Pendidikan Indonesia</span>
            </div>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="index.php" class="nav-link <?= $page == 'index.php' ? 'active' : '' ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
                <span><?= $isAdminRole ? 'Dashboard' : 'Beranda' ?></span>
            </a>
            <a href="sarpras.php" class="nav-link <?= $page == 'sarpras.php' ? 'active' : '' ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" y1="22" x2="12" y2="12"/></svg>
                <span>Katalog Alat</span>
            </a>
            <a href="peminjaman.php" class="nav-link <?= $page == 'peminjaman.php' ? 'active' : '' ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3h5v5"/><path d="M8 3H3v5"/><path d="M12 22v-8.3a4 4 0 0 0-1.172-2.872L3 3"/><path d="m15 9 6-6"/></svg>
                <span><?= $isAdminRole ? 'Peminjaman' : 'Peminjaman Saya' ?></span>
            </a>
            <a href="kerusakan.php" class="nav-link <?= $page == 'kerusakan.php' ? 'active' : '' ?>">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>Kerusakan</span>
            </a>

            <?php if ($authUser): ?>
            <div class="nav-account-mobile">
                <span class="user-pill">
                    <span class="user-role-tag <?= $isAdminRole ? 'tag-admin' : 'tag-user' ?>"><?= htmlspecialchars($authUser['label_role']) ?></span>
                    <span class="user-pill-name"><?= htmlspecialchars($authUser['nama']) ?></span>
                </span>
                <a href="logout.php" class="btn-logout" title="Keluar dari akun">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </a>
            </div>
            <?php endif; ?>
        </nav>

        <?php if ($authUser): ?>
        <div class="account-bar">
            <div class="user-pill" title="<?= htmlspecialchars($authUser['email']) ?>">
                <span class="user-role-tag <?= $isAdminRole ? 'tag-admin' : 'tag-user' ?>"><?= htmlspecialchars($authUser['label_role']) ?></span>
                <div class="user-pill-info">
                    <span class="user-pill-name"><?= htmlspecialchars($authUser['nama']) ?></span>
                    <span class="user-pill-email"><?= htmlspecialchars($authUser['email']) ?></span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout" title="Keluar">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span>Keluar</span>
            </a>
        </div>
        <?php endif; ?>
    </div>
</header>
<main class="container">
