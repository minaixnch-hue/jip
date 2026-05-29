<?php
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$current_user = current_user();
if (!$current_user) {
    redirect('login.php');
}

$current_level = (int)($current_user['level'] ?? 99);
$current_page  = basename($_SERVER['PHP_SELF']);

// Akses berdasarkan level (1=Admin, 2=HRD, 3=Accounting&Finance, 4=Direktur, 5=Karyawan)
$allowed_pages = ['index.php', 'logout.php'];
if ($current_level == 2) { // HRD
    $allowed_pages = array_merge($allowed_pages, [
        'karyawan_list.php','karyawan_add.php','karyawan_edit.php',
        'absensi_list.php','absensi_add.php','absensi_rekap.php',
        'lembur_list.php','lembur_add.php','laporan_absensi.php','laporan_lembur.php',
        'peminjaman.php'
    ]);
} elseif ($current_level == 3) { // Accounting & Finance
    $allowed_pages = array_merge($allowed_pages, [
        'karyawan_list.php','absensi_list.php','laporan_absensi.php',
        'lembur_list.php','laporan_lembur.php',
        'peminjaman.php','laporan_pinjaman.php',
        'pph21.php','penggajian_list.php','penggajian_proses.php',
        'slip_gaji.php','laporan_gaji.php',
        'bulk_transfer.php','bulk_transfer_process.php',
    ]);
} elseif ($current_level == 4) { // Direktur
    $allowed_pages = array_merge($allowed_pages, [
        'karyawan_list.php','absensi_list.php','lembur_list.php',
        'peminjaman.php','laporan_pinjaman.php','pph21.php',
        'penggajian_list.php','slip_gaji.php','laporan_gaji.php',
        'laporan_absensi.php','laporan_lembur.php'
    ]);
} elseif ($current_level == 5) { // Karyawan
    $allowed_pages = array_merge($allowed_pages, ['slip_gaji.php','peminjaman.php']);
} elseif ($current_level == 1) { // Admin - akses semua
    $allowed_pages = null;
}

if ($allowed_pages !== null && !in_array($current_page, $allowed_pages, true)) {
    redirect('index.php');
}

$page_title = $page_title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
<title><?= $page_title ?> - Sistem Penggajian</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/animate.css">
<link rel="stylesheet" href="assets/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="assets/plugins/fontawesome/css/fontawesome.min.css">
<link rel="stylesheet" href="assets/plugins/fontawesome/css/all.min.css">
<link rel="stylesheet" href="assets/plugins/toastr/toatr.css">
<link rel="stylesheet" href="assets/css/style.css?v=1.0.1">
</head>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">

<!-- Header -->
<div class="header">
<div class="header-left active">
<a href="index.php" class="logo"><span style="color:#fff;font-weight:bold;font-size:16px;">💼 SI Penggajian</span></a>
<a id="toggle_btn" href="javascript:void(0);"></a>
</div>
<a id="mobile_btn" class="mobile_btn" href="#sidebar"><span class="bar-icon"><span></span><span></span><span></span></span></a>
<ul class="nav user-menu">
<li class="nav-item dropdown has-arrow main-drop">
<a href="javascript:void(0);" class="dropdown-toggle nav-link userset" data-bs-toggle="dropdown">
<span class="user-img"><img src="assets/img/profiles/avator1.jpg" alt=""><span class="status online"></span></span>
</a>
<div class="dropdown-menu menu-drop-user">
<div class="profilename">
<div class="profileset">
<span class="user-img"><img src="assets/img/profiles/avator1.jpg" alt=""><span class="status online"></span></span>
<div class="profilesets">
<h6><?= htmlspecialchars($current_user['nm_user'] ?? 'User') ?></h6>
<h5><?= labelLevel($current_level) ?></h5>
</div>
</div>
<hr class="m-0">
<a class="dropdown-item logout pb-0" href="logout.php"><img src="assets/img/icons/log-out.svg" class="me-2" alt="img">Logout</a>
</div>
</div>
</li>
</ul>
</div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
<div class="sidebar-inner slimscroll">
<div id="sidebar-menu" class="sidebar-menu">
<ul>

<li class="<?= $current_page=='index.php'?'active':'' ?>">
<a href="index.php"><img src="assets/img/icons/dashboard.svg" alt="img"><span> Dashboard</span></a>
</li>

<?php if ($current_level == 5): // Karyawan ?>
<li><a href="peminjaman.php"><img src="assets/img/icons/purchase1.svg" alt="img"><span> Pinjaman Saya</span></a></li>
<li><a href="slip_gaji.php"><img src="assets/img/icons/dollar-square.svg" alt="img"><span> Slip Gaji Saya</span></a></li>

<?php else: ?>

<!-- KARYAWAN -->
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['karyawan_list.php','karyawan_add.php','karyawan_edit.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/users1.svg" alt="img"><span> Karyawan</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="karyawan_list.php" class="<?= $current_page=='karyawan_list.php'?'active':'' ?>">Daftar Karyawan</a></li>
<?php if ($current_level == 1 || $current_level == 2): ?>
<li><a href="karyawan_add.php" class="<?= $current_page=='karyawan_add.php'?'active':'' ?>">Tambah Karyawan</a></li>
<?php endif; ?>
</ul>
</li>

<!-- ABSENSI -->
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['absensi_list.php','absensi_add.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/time.svg" alt="img"><span> Absensi</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="absensi_list.php" class="<?= $current_page=='absensi_list.php'?'active':'' ?>">Data Absensi</a></li>
<?php if ($current_level <= 2): ?>
<li><a href="absensi_add.php" class="<?= $current_page=='absensi_add.php'?'active':'' ?>">Input Absensi</a></li>
<?php endif; ?>
</ul>
</li>

<!-- LEMBUR -->
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['lembur_list.php','lembur_add.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/edit-5.svg" alt="img"><span> Lembur</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="lembur_list.php" class="<?= $current_page=='lembur_list.php'?'active':'' ?>">Data Lembur</a></li>
<?php if ($current_level <= 2): ?>
<li><a href="lembur_add.php" class="<?= $current_page=='lembur_add.php'?'active':'' ?>">Input Lembur</a></li>
<?php endif; ?>
</ul>
</li>

<?php if ($current_level != 4): // Direktur tidak bisa input pinjaman ?>
<!-- PINJAMAN -->
<li class="<?= $current_page=='peminjaman.php'?'active':'' ?>">
<a href="peminjaman.php"><img src="assets/img/icons/purchase1.svg" alt="img"><span> Pinjaman</span></a>
</li>
<?php endif; ?>

<?php if (in_array($current_level, [1,3])): // Admin & Accounting ?>
<!-- PPH21 -->
<li class="<?= $current_page=='pph21.php'?'active':'' ?>">
<a href="pph21.php"><i class="fas fa-percent me-2 text-danger"></i><span> PPh 21</span></a>
</li>

<!-- PENGGAJIAN -->
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['penggajian_list.php','penggajian_proses.php','slip_gaji.php','bulk_transfer.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/dollar-square.svg" alt="img"><span> Penggajian</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="penggajian_list.php" class="<?= $current_page=='penggajian_list.php'?'active':'' ?>">Daftar Penggajian</a></li>
<li><a href="penggajian_proses.php" class="<?= $current_page=='penggajian_proses.php'?'active':'' ?>">Proses Penggajian</a></li>
<li><a href="bulk_transfer.php" class="<?= $current_page=='bulk_transfer.php'?'active':'' ?>" style="color:#4778ff;">
    <i class="fas fa-paper-plane me-1"></i> Transfer Gaji (Midtrans)</a></li>
</ul>
</li>
<?php endif; ?>

<?php if ($current_level == 4): // Direktur bisa lihat penggajian ?>
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['penggajian_list.php','slip_gaji.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/dollar-square.svg" alt="img"><span> Penggajian</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="penggajian_list.php" class="<?= $current_page=='penggajian_list.php'?'active':'' ?>">Daftar Penggajian</a></li>
</ul>
</li>
<?php endif; ?>

<!-- MASTER DATA (Admin only) -->
<?php if ($current_level == 1): ?>
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['jabatan.php','ptkp.php','users.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/settings.svg" alt="img"><span> Master Data</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="jabatan.php" class="<?= $current_page=='jabatan.php'?'active':'' ?>">Jabatan</a></li>
<li><a href="ptkp.php" class="<?= $current_page=='ptkp.php'?'active':'' ?>">PTKP</a></li>
<li><a href="users.php" class="<?= $current_page=='users.php'?'active':'' ?>">Manajemen User</a></li>
</ul>
</li>
<?php endif; ?>

<!-- LAPORAN -->
<li class="submenu">
<a href="javascript:void(0);" class="<?= in_array($current_page,['laporan_gaji.php','laporan_absensi.php','laporan_lembur.php','laporan_pinjaman.php'])?'active subdrop':'' ?>"><img src="assets/img/icons/time.svg" alt="img"><span> Laporan</span><span class="menu-arrow"></span></a>
<ul>
<li><a href="laporan_absensi.php" class="<?= $current_page=='laporan_absensi.php'?'active':'' ?>">Laporan Absensi</a></li>
<li><a href="laporan_lembur.php" class="<?= $current_page=='laporan_lembur.php'?'active':'' ?>">Laporan Lembur</a></li>
<?php if ($current_level != 2): ?>
<li><a href="laporan_pinjaman.php" class="<?= $current_page=='laporan_pinjaman.php'?'active':'' ?>">Laporan Pinjaman</a></li>
<li><a href="laporan_gaji.php" class="<?= $current_page=='laporan_gaji.php'?'active':'' ?>">Laporan Penggajian</a></li>
<?php endif; ?>
</ul>
</li>

<?php endif; // end else (non-karyawan) ?>
</ul>
</div>
</div>
</div>

<!-- Page Wrapper -->
<div class="page-wrapper">
<div class="content">

<?php if (isset($_SESSION['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= $_SESSION['msg'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['msg']); endif; ?>

<?php if (isset($_SESSION['err'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= $_SESSION['err'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['err']); endif; ?>
