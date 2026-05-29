<?php
$page_title = 'Rekap Absensi';
require_once 'includes/header.php';

$bulan = $_GET['bulan'] ?? date('n');
$tahun = $_GET['tahun'] ?? date('Y');
$nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$result = $conn->query("SELECT k.nik, k.nama,
    SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) as alpha,
    SUM(CASE WHEN a.status='Cuti' THEN 1 ELSE 0 END) as cuti,
    COUNT(a.id) as total
    FROM karyawan k 
    LEFT JOIN absensi a ON k.id=a.karyawan_id AND MONTH(a.tanggal)=$bulan AND YEAR(a.tanggal)=$tahun
    WHERE k.status='Aktif'
    GROUP BY k.id ORDER BY k.nama");
?>

<div class="page-header">
    <div class="page-title"><h4>Rekap Absensi</h4><h6>Rekap absensi <?= $nama_bulan[$bulan] ?> <?= $tahun ?></h6></div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="row mb-3">
            <div class="col-lg-3">
                <select name="bulan" class="form-control">
                    <?php for($i=1;$i<=12;$i++): ?>
                    <option value="<?= $i ?>" <?= $i==$bulan?'selected':'' ?>><?= $nama_bulan[$i] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <select name="tahun" class="form-control">
                    <?php for($y=2020;$y<=date('Y');$y++): ?>
                    <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <button type="submit" class="btn btn-primary">Filter</button>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr><th>NIK</th><th>Nama</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpha</th><th>Cuti</th><th>Total</th></tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['nik'] ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><span class="badges bg-lightgreen"><?= $row['hadir'] ?></span></td>
                        <td><span class="badges bg-lightyellow"><?= $row['izin'] ?></span></td>
                        <td><span class="badges bg-lightpurple"><?= $row['sakit'] ?></span></td>
                        <td><span class="badges bg-lightred"><?= $row['alpha'] ?></span></td>
                        <td><span class="badges bg-lightgrey"><?= $row['cuti'] ?></span></td>
                        <td><strong><?= $row['total'] ?></strong></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
