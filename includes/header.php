<?php
if (!isset($pageTitle)) $pageTitle = 'Dashboard';
$uri = $_SERVER['REQUEST_URI'] ?? '';
$scriptName = str_replace('\\\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$modulePos = strpos($scriptName, '/modules/');
$basePath = $modulePos !== false ? substr($scriptName, 0, $modulePos) : rtrim(dirname($scriptName), '/');
if ($basePath === '/') $basePath = '';
function navActive(string $needle): string { global $uri; return str_contains($uri, $needle) ? ' active' : ''; }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($pageTitle) ?> · Absensi SDN Ciburayut 01</title>
<link rel="stylesheet" href="<?= h($basePath) ?>/assets/css/app.css?v=20261019rapor1">
</head>
<body>
<div class="app-shell">
<aside class="sidebar" id="sidebar">
  <div class="brand"><div class="brand-mark">AC</div><div><strong>ABSENSI<span>+</span></strong><small>SDN CIBURAYUT 01</small></div><button class="close-menu" id="closeMenu" aria-label="Tutup menu">×</button></div>
  <div class="nav-caption">MENU UTAMA</div>
  <nav class="nav-list">
    <?php if (($_SESSION['role'] ?? '') === 'siswa'): ?>
    <a class="nav-link<?= (str_ends_with($uri, '/index.php') && !str_contains($uri, '/modules/')) ? ' active' : '' ?>" href="<?= h($basePath) ?>/index.php"><span>▦</span>Dashboard</a>
    <a class="nav-link<?= navActive('/modules/surat_siswa/') ?>" href="<?= h($basePath) ?>/modules/surat_siswa/index.php"><span>📝</span>Pengajuan Izin / Sakit</a>
    <a class="nav-link<?= navActive('/modules/akun_saya/profil.php') ?>" href="<?= h($basePath) ?>/modules/akun_saya/profil.php"><span>👤</span>Edit Profil</a>
    <?php else: ?>
    <a class="nav-link<?= (str_ends_with($uri, '/index.php') && !str_contains($uri, '/modules/')) ? ' active' : '' ?>" href="<?= h($basePath) ?>/index.php"><span>▦</span>Dashboard</a>
    <div class="nav-group<?= navActive('/modules/absensi/') ?>">
      <button class="nav-group-toggle<?= navActive('/modules/absensi/') ?>" type="button" aria-expanded="<?= str_contains($uri, '/modules/absensi/') ? 'true' : 'false' ?>" aria-controls="nav-absensi">
        <span class="nav-icon">◉</span><span class="nav-label">Absensi</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= str_contains($uri, '/modules/absensi/') ? ' expanded' : '' ?>" id="nav-absensi">
        <a class="nav-sublink<?= str_contains($uri, '/modules/absensi/') && (($_GET['jenis'] ?? 'siswa') !== 'guru') ? ' active' : '' ?>" href="<?= h($basePath) ?>/modules/absensi/index.php?jenis=siswa"><span>☻</span>Absensi Siswa</a>
        <a class="nav-sublink<?= str_contains($uri, '/modules/absensi/') && (($_GET['jenis'] ?? '') === 'guru') ? ' active' : '' ?>" href="<?= h($basePath) ?>/modules/absensi/index.php?jenis=guru"><span>🎓</span>Absensi Guru</a>
        <a class="nav-sublink<?= navActive('/modules/kartu/') ?>" href="<?= h($basePath) ?>/modules/kartu/index.php"><span>▣</span>Cetak Kartu QR</a>
      </div>
    </div>

    <div class="nav-group<?= navActive('/modules/guru/') ?>" >
      <button class="nav-group-toggle<?= navActive('/modules/guru/') ?>" type="button" aria-expanded="<?= str_contains($uri, '/modules/guru/') ? 'true' : 'false' ?>" aria-controls="nav-gtk">
        <span class="nav-icon">🎓</span><span class="nav-label">GTK</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= str_contains($uri, '/modules/guru/') ? ' expanded' : '' ?>" id="nav-gtk">
        <a class="nav-sublink<?= navActive('/modules/guru/') ?>" href="<?= h($basePath) ?>/modules/guru/index.php"><span>🎓</span>Guru</a>
        <a class="nav-sublink<?= navActive('/modules/profil_guru/') ?>" href="<?= h($basePath) ?>/modules/profil_guru/index.php"><span>👤</span>Profil Guru</a>
        <a class="nav-sublink<?= navActive('/modules/administrasi_guru/') ?>" href="<?= h($basePath) ?>/modules/administrasi_guru/index.php"><span>📚</span>Administrasi Guru</a>
        <a class="nav-sublink<?= navActive('/modules/tendik/') ?>" href="<?= h($basePath) ?>/modules/tendik/index.php"><span>🎓</span>Tendik</a>
        <a class="nav-sublink<?= navActive('/modules/gtk_nonaktif/') ?>" href="<?= h($basePath) ?>/modules/gtk_nonaktif/index.php"><span>📋</span>GTK Non-Aktif</a>
      </div>
    </div>

    <div class="nav-group<?= navActive('/modules/siswa/') ?>">
      <button class="nav-group-toggle<?= navActive('/modules/siswa/') ?>" type="button" aria-expanded="<?= str_contains($uri, '/modules/siswa/') ? 'true' : 'false' ?>" aria-controls="nav-siswa">
        <span class="nav-icon">☻</span><span class="nav-label">Peserta Didik</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= str_contains($uri, '/modules/siswa/') ? ' expanded' : '' ?>" id="nav-siswa">
        <a class="nav-sublink<?= navActive('/modules/siswa/') ?>" href="<?= h($basePath) ?>/modules/siswa/index.php"><span>☻</span>Peserta Didik</a>
        <a class="nav-sublink<?= navActive('/modules/pd_keluar/') ?>" href="<?= h($basePath) ?>/modules/pd_keluar/index.php"><span>📋</span>PD Keluar</a>
      </div>
    </div>

    <div class="nav-group">
      <button class="nav-group-toggle" type="button" aria-expanded="false" aria-controls="nav-rombel">
        <span class="nav-icon">♟</span><span class="nav-label">Rombongan Belajar</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= (str_contains($uri, '/modules/rombel/') || str_contains($uri, '/modules/ekskul/') || str_contains($uri, '/modules/matpel_pilihan/')) ? ' expanded' : '' ?>" id="nav-rombel">
        <a class="nav-sublink<?= navActive('/modules/rombel/') ?>" href="<?= h($basePath) ?>/modules/rombel/index.php"><span>♟</span>Reguler</a>
        <a class="nav-sublink<?= navActive('/modules/ekskul/') ?>" href="<?= h($basePath) ?>/modules/ekskul/index.php"><span>⚽</span>Ekskul</a>
        <a class="nav-sublink<?= navActive('/modules/matpel_pilihan/') ?>" href="<?= h($basePath) ?>/modules/matpel_pilihan/index.php"><span>⚑</span>Matpel Pilihan</a>
      </div>
    </div>

    <div class="nav-group">
      <button class="nav-group-toggle" type="button" aria-expanded="false" aria-controls="nav-nilai">
        <span class="nav-icon">▤</span><span class="nav-label">Nilai</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= str_contains($uri, '/modules/nilai/') ? ' expanded' : '' ?>" id="nav-nilai">
        <a class="nav-sublink<?= navActive('/modules/nilai/') ?>" href="<?= h($basePath) ?>/modules/nilai/index.php"><span>▤</span>Rapor</a>
      </div>
    </div>

    <a class="nav-link<?= navActive('/modules/laporan/') ?>" href="<?= h($basePath) ?>/modules/laporan/index.php"><span>▤</span>Laporan</a>
    <div class="nav-group<?php echo navActive('/modules/arkas_import/') ? ' active' : '' ?>">
  <button class="nav-group-toggle<?php echo navActive('/modules/arkas_import/') ? ' active' : '' ?>" type="button" aria-expanded="<?php echo str_contains($uri, '/modules/arkas_import/') ? 'true' : 'false' ?>" aria-controls="nav-arkas-import">
    <span class="nav-icon">⬇️</span><span class="nav-label">Import ARKAS</span><span class="nav-chevron">⌄</span>
  </button>
  <div class="nav-submenu<?php echo str_contains($uri, '/modules/arkas_import/') ? ' expanded' : '' ?>" id="nav-arkas-import">
    <a class="nav-sublink<?php echo navActive('/modules/arkas_import/') ? ' active' : '' ?>" href="<?= h($basePath) ?>/modules/arkas_import/index.php"><span class="nav-icon">📥</span>Import Data ARKAS</a>
  </div>
</div>
<?php if (($_SESSION['role'] ?? '') === 'admin'): ?>

    <div class="nav-group<?= (str_contains($uri, '/modules/spj_bosp/') || str_contains($uri, '/modules/spj_bos_kinerja/')) ? ' active' : '' ?>">
      <button class="nav-group-toggle<?= (str_contains($uri, '/modules/spj_bosp/') || str_contains($uri, '/modules/spj_bos_kinerja/')) ? ' active' : '' ?>" type="button" aria-expanded="<?= (str_contains($uri, '/modules/spj_bosp/') || str_contains($uri, '/modules/spj_bos_kinerja/')) ? 'true' : 'false' ?>" aria-controls="nav-spj">
        <span class="nav-icon">▤</span><span class="nav-label">SPJ</span><span class="nav-chevron">⌄</span>
      </button>
      <div class="nav-submenu<?= (str_contains($uri, '/modules/spj_bosp/') || str_contains($uri, '/modules/spj_bos_kinerja/')) ? ' expanded' : '' ?>" id="nav-spj">
        <a class="nav-sublink<?= (str_contains($uri, '/modules/spj_bosp/index.php') || str_ends_with($uri, '/modules/spj_bosp/') || str_ends_with($uri, '/modules/spj_bosp')) ? ' active' : '' ?>" href="<?= h($basePath) ?>/modules/spj_bosp/index.php"><span>📁</span>SPJ BOSP</a>
        <a class="nav-sublink<?= (str_contains($uri, '/modules/spj_bos_kinerja/index.php') || str_ends_with($uri, '/modules/spj_bos_kinerja/') || str_ends_with($uri, '/modules/spj_bos_kinerja')) ? ' active' : '' ?>" href="<?= h($basePath) ?>/modules/spj_bos_kinerja/index.php"><span>📂</span>SPJ BOS Kinerja</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/rencana_bulanan.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/rencana_bulanan.php"><span>📅</span>Anggaran &amp; Rencana Bulanan</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/impor_rkas.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/impor_rkas.php"><span>📥</span>Impor RKAS</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/impor_bku.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/impor_bku.php"><span>📄</span>Impor BKU</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/pemetaan_rkas.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/pemetaan_rkas.php"><span>🔗</span>Pemetaan Realisasi RKAS</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/laporan_realisasi.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/laporan_realisasi.php"><span>📊</span>Laporan Realisasi SPJ</a>
        <a class="nav-sublink<?= navActive('/modules/spj_bosp/standing_instruction.php') ?>" href="<?= h($basePath) ?>/modules/spj_bosp/standing_instruction.php"><span>📝</span>Standing Instruction (SI)</a>
      </div>
    </div>

    <a class="nav-link<?= navActive('/modules/pengguna/') ?>" href="<?= h($basePath) ?>/modules/pengguna/index.php"><span>⚙</span>Kelola Akun</a>
    <?php endif; ?>
    <?php endif; ?>
  </nav>
  <div class="sidebar-bottom"><div class="school-avatar">SD</div><div><strong>SDN Ciburayut 01</strong><small>Mode pengembangan lokal</small></div></div>
</aside>
<div class="main-area">
<header class="topbar"><button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button><div class="crumb">Sekolah <span>/</span> <strong><?= h($pageTitle) ?></strong></div><div class="top-actions"><span class="local-badge"><i></i> LOCAL DEV</span><div class="user-avatar"><?= h(mb_substr((string)($_SESSION['nama'] ?? 'A'),0,1)) ?></div><div class="user-meta"><strong><?= h($_SESSION['nama'] ?? 'Pengguna') ?></strong><small><?= h(strtoupper((string)($_SESSION['role'] ?? ''))) ?></small></div><a href="<?= h($basePath) ?>/modules/akun_saya/password.php" style="margin-left:12px;color:#2459d3;font-size:12px;font-weight:800;text-decoration:none">Ganti Password</a><a href="<?= h($basePath) ?>/logout.php" style="margin-left:12px;color:#b42318;font-size:12px;font-weight:800;text-decoration:none">Keluar</a></div></header>
<main class="page-content">
