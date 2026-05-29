<?php
require_once 'config/database.php';
require_login();

$page_title = 'Laporan Absensi';
require_once 'includes/header.php';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$result = $conn->query("SELECT k.kd_karyawan, k.nm_karyawan, j.nm_jabatan,
    SUM(CASE WHEN a.status_masuk='0' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status_masuk='1' THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status_masuk='2' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN a.status_masuk='3' THEN 1 ELSE 0 END) as alpha,
    COUNT(a.id) as total_hari
    FROM karyawan k
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN absensi a ON k.kd_karyawan = a.kd_karyawan
        AND MONTH(a.tanggal)=$bulan AND YEAR(a.tanggal)=$tahun
    GROUP BY k.kd_karyawan
    ORDER BY k.nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Laporan Absensi</h4><h6>Rekap kehadiran karyawan per periode</h6></div>
    <div class="page-btn">
        <a href="export/export_absensi.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-added">Export Excel</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto"><label>Bulan</label>
                <select name="bulan" class="form-control">
                    <?php for($i=1;$i<=12;$i++): ?>
                    <option value="<?= str_pad($i,2,'0',STR_PAD_LEFT) ?>" <?= str_pad($i,2,'0',STR_PAD_LEFT)==$bulan?'selected':'' ?>><?= bulanIndonesia($i) ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto"><label>Tahun</label>
                <select name="tahun" class="form-control">
                    <?php for($y=2020;$y<=date('Y');$y++): ?>
                    <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto"><button type="submit" class="btn btn-submit">Tampilkan</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5 class="mb-3">Rekap Absensi <?= bulanIndonesia((int)$bulan) ?> <?= $tahun ?></h5>
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-primary">
                    <tr><th>No</th><th>Kode</th><th>Nama Karyawan</th><th>Jabatan</th>
                        <th class="text-success">Hadir</th><th class="text-warning">Izin</th>
                        <th class="text-info">Sakit</th><th class="text-danger">Alpha</th><th>Total</th></tr>
                </thead>
                <tbody>
                <?php $no=1; if ($result) while ($row=$result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['kd_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td class="text-success fw-bold"><?= $row['hadir'] ?></td>
                        <td class="text-warning"><?= $row['izin'] ?></td>
                        <td class="text-info"><?= $row['sakit'] ?></td>
                        <td class="text-danger"><?= $row['alpha'] ?></td>
                        <td><?= $row['total_hari'] ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
