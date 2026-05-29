<?php
require_once 'config/database.php';
require_login();
$page_title = 'Dashboard';
require_once 'includes/header.php';

$user = current_user();
$level = (int)($user['level'] ?? 5);
$bulan_ini = date('m');
$tahun_ini = date('Y');
$periode = "$tahun_ini-$bulan_ini";

// Stats
$total_karyawan   = $conn->query("SELECT COUNT(*) as t FROM karyawan")->fetch_assoc()['t'];
$total_gaji       = $conn->query("SELECT COALESCE(SUM(gaji_bersih),0) as t FROM penggajian WHERE periode_penggajian='$periode'")->fetch_assoc()['t'];
$sudah_bayar      = $conn->query("SELECT COUNT(*) as t FROM penggajian WHERE periode_penggajian='$periode' AND status_bayar='Sudah'")->fetch_assoc()['t'];
$belum_bayar      = $conn->query("SELECT COUNT(*) as t FROM penggajian WHERE periode_penggajian='$periode' AND status_bayar='Belum'")->fetch_assoc()['t'];
$hadir_hari_ini   = $conn->query("SELECT COUNT(*) as t FROM absensi WHERE tanggal=CURDATE() AND status_masuk='0'")->fetch_assoc()['t'];
$pinjaman_aktif   = $conn->query("SELECT COUNT(*) as t FROM peminjaman WHERE status_lunas='Hutang'")->fetch_assoc()['t'];
$permohonan_pending = $conn->query("SELECT COUNT(*) as t FROM peminjaman WHERE status='Pending'")->fetch_assoc()['t'];
$total_lembur     = $conn->query("SELECT COALESCE(SUM(total_upah),0) as t FROM lembur WHERE MONTH(tanggal)=$bulan_ini AND YEAR(tanggal)=$tahun_ini")->fetch_assoc()['t'];
?>

<div class="row">
    <div class="col-xl-3 col-sm-6 col-12 d-flex">
        <div class="card flex-fill border-0 shadow-sm" style="border-left:4px solid #1a3c5e !important">
            <div class="card-body">
                <div class="dash-widget-header d-flex align-items-center">
                    <span class="dash-widget-icon bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;"><i class="fas fa-users"></i></span>
                    <div class="ms-3">
                        <div class="text-muted small fw-bold">Total Karyawan</div>
                        <div class="h4 mb-0 fw-bold text-dark"><?= $total_karyawan ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 d-flex">
        <div class="card flex-fill border-0 shadow-sm" style="border-left:4px solid #28a745 !important">
            <div class="card-body">
                <div class="dash-widget-header d-flex align-items-center">
                    <span class="dash-widget-icon bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;"><i class="fas fa-money-bill-wave"></i></span>
                    <div class="ms-3">
                        <div class="text-muted small fw-bold">Total Gaji <?= bulanIndonesia((int)$bulan_ini) ?></div>
                        <div class="h4 mb-0 fw-bold text-dark"><?= formatRupiah($total_gaji) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 d-flex">
        <div class="card flex-fill border-0 shadow-sm" style="border-left:4px solid #ffc107 !important">
            <div class="card-body">
                <div class="dash-widget-header d-flex align-items-center">
                    <span class="dash-widget-icon bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;"><i class="fas fa-user-check"></i></span>
                    <div class="ms-3">
                        <div class="text-muted small fw-bold">Hadir Hari Ini</div>
                        <div class="h4 mb-0 fw-bold text-dark"><?= $hadir_hari_ini ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12 d-flex">
        <div class="card flex-fill border-0 shadow-sm" style="border-left:4px solid #dc3545 !important">
            <div class="card-body">
                <div class="dash-widget-header d-flex align-items-center">
                    <span class="dash-widget-icon bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; min-width: 40px;"><i class="fas fa-hand-holding-usd"></i></span>
                    <div class="ms-3">
                        <div class="text-muted small fw-bold">Pinjaman Aktif</div>
                        <div class="h4 mb-0 fw-bold text-dark"><?= $pinjaman_aktif ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Status Penggajian Bulan Ini -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><h5 class="card-title">Status Penggajian <?= bulanIndonesia((int)$bulan_ini) ?> <?= $tahun_ini ?></h5></div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded mb-2">
                            <h3 class="text-success mb-0"><?= $sudah_bayar ?></h3>
                            <small class="text-muted">Sudah Dibayar</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded mb-2">
                            <h3 class="text-warning mb-0"><?= $belum_bayar ?></h3>
                            <small class="text-muted">Belum Dibayar</small>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1"><span>Total Lembur Bulan Ini</span><strong><?= formatRupiah($total_lembur) ?></strong></div>
                    <div class="d-flex justify-content-between"><span>Permohonan Pinjaman Pending</span><strong class="text-warning"><?= $permohonan_pending ?></strong></div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <a href="penggajian_proses.php" class="btn btn-sm btn-primary">Proses Gaji</a>
                    <a href="laporan_gaji.php" class="btn btn-sm btn-outline-primary">Lihat Laporan</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Penggajian Terbaru -->
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><h5 class="card-title">Penggajian Terbaru</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Karyawan</th><th>Periode</th><th>Gaji Bersih</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php
                        $terbaru = $conn->query("SELECT p.*, k.nm_karyawan FROM penggajian p JOIN karyawan k ON p.kd_karyawan=k.kd_karyawan ORDER BY p.no_penggajian DESC LIMIT 6");
                        while ($r = $terbaru->fetch_assoc()):
                            $pp = explode('-', $r['periode_penggajian']);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($r['nm_karyawan']) ?></td>
                            <td><?= bulanIndonesia((int)($pp[1]??0)) ?> <?= $pp[0]??'' ?></td>
                            <td><?= formatRupiah($r['gaji_bersih']) ?></td>
                            <td><span class="badges <?= $r['status_bayar']=='Sudah'?'bg-lightgreen':'bg-lightyellow' ?>"><?= $r['status_bayar'] ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Menu Cepat -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h5 class="card-title">Menu Cepat</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="karyawan_list.php" class="text-decoration-none">
                            <div class="p-3 border rounded hover-shadow">
                                <i class="fas fa-users fa-2x text-primary mb-2 d-block"></i>
                                <small class="fw-bold">Karyawan</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="absensi_add.php" class="text-decoration-none">
                            <div class="p-3 border rounded">
                                <i class="fas fa-calendar-check fa-2x text-success mb-2 d-block"></i>
                                <small class="fw-bold">Input Absensi</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="lembur_add.php" class="text-decoration-none">
                            <div class="p-3 border rounded">
                                <i class="fas fa-clock fa-2x text-warning mb-2 d-block"></i>
                                <small class="fw-bold">Input Lembur</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="peminjaman.php" class="text-decoration-none">
                            <div class="p-3 border rounded">
                                <i class="fas fa-file-invoice-dollar fa-2x text-info mb-2 d-block"></i>
                                <small class="fw-bold">Pinjaman</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="pph21.php" class="text-decoration-none">
                            <div class="p-3 border rounded">
                                <i class="fas fa-percent fa-2x text-danger mb-2 d-block"></i>
                                <small class="fw-bold">Hitung PPh21</small>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-2 col-md-4 col-6 text-center">
                        <a href="penggajian_proses.php" class="text-decoration-none">
                            <div class="p-3 border rounded">
                                <i class="fas fa-cog fa-2x text-secondary mb-2 d-block"></i>
                                <small class="fw-bold">Proses Penggajian</small>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
