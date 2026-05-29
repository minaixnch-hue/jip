<?php
require_once '../config/database.php';
require_login();

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$result = $conn->query("SELECT k.kd_karyawan, k.nm_karyawan, j.nm_jabatan,
    SUM(CASE WHEN a.status_masuk='0' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status_masuk='1' THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status_masuk='2' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN a.status_masuk='3' THEN 1 ELSE 0 END) as alpha,
    COUNT(a.id) as total
    FROM karyawan k
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN absensi a ON k.kd_karyawan = a.kd_karyawan AND MONTH(a.tanggal)=$bulan AND YEAR(a.tanggal)=$tahun
    GROUP BY k.kd_karyawan ORDER BY k.nm_karyawan");

$nm_bulan = bulanIndonesia((int)$bulan);
header('Content-Type: application/vnd.ms-excel');
header("Content-Disposition: attachment; filename=Absensi_{$nm_bulan}_{$tahun}.xls");
?>
<table border="1">
<tr><th colspan="8">LAPORAN ABSENSI <?= strtoupper($nm_bulan) ?> <?= $tahun ?></th></tr>
<tr><th>No</th><th>Kode</th><th>Nama</th><th>Jabatan</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpha</th></tr>
<?php $no=1; while ($r=$result->fetch_assoc()): ?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= $r['kd_karyawan'] ?></td>
    <td><?= $r['nm_karyawan'] ?></td>
    <td><?= $r['nm_jabatan'] ?></td>
    <td><?= $r['hadir'] ?></td>
    <td><?= $r['izin'] ?></td>
    <td><?= $r['sakit'] ?></td>
    <td><?= $r['alpha'] ?></td>
</tr>
<?php endwhile; ?>
</table>
