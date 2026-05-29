<?php
require_once 'config/database.php';
require_login();
$page_title = 'Laporan Lembur';
require_once 'includes/header.php';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$result = $conn->query("SELECT k.kd_karyawan, k.nm_karyawan, j.nm_jabatan,
    COUNT(l.id) as jml_lembur, SUM(l.jml_jam) as total_jam, SUM(l.total_upah) as total_upah
    FROM karyawan k
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN lembur l ON k.kd_karyawan = l.kd_karyawan
        AND MONTH(l.tanggal)=$bulan AND YEAR(l.tanggal)=$tahun
    GROUP BY k.kd_karyawan ORDER BY k.nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Laporan Lembur</h4><h6>Rekap lembur karyawan per periode</h6></div>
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
        <h5 class="mb-3">Rekap Lembur <?= bulanIndonesia((int)$bulan) ?> <?= $tahun ?></h5>
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-primary">
                    <tr><th>No</th><th>Kode</th><th>Nama Karyawan</th><th>Jabatan</th><th>Jml Lembur</th><th>Total Jam</th><th>Total Upah</th></tr>
                </thead>
                <tbody>
                <?php $no=1; $tot=0; if ($result) while ($row=$result->fetch_assoc()): $tot+=$row['total_upah']; ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['kd_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= $row['jml_lembur'] ?> kali</td>
                        <td><?= $row['total_jam'] ?> jam</td>
                        <td><strong><?= formatRupiah($row['total_upah']) ?></strong></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold">
                    <tr><td colspan="6" class="text-end">TOTAL</td><td><?= formatRupiah($tot) ?></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
