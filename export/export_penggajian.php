<?php
require_once '../config/database.php';
require_login();

$bulan  = $_GET['bulan'] ?? date('m');
$tahun  = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT);

$result = $conn->query("SELECT p.*, k.kd_karyawan, k.nm_karyawan, k.nik, j.nm_jabatan
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    WHERE p.periode_penggajian='$periode'
    ORDER BY k.nm_karyawan");

$nm_bulan = bulanIndonesia((int)$bulan);
header('Content-Type: application/vnd.ms-excel');
header("Content-Disposition: attachment; filename=Penggajian_{$nm_bulan}_{$tahun}.xls");
?>
<table border="1">
<tr><th colspan="12">LAPORAN PENGGAJIAN <?= strtoupper($nm_bulan) ?> <?= $tahun ?></th></tr>
<tr>
    <th>No</th><th>NIK</th><th>Nama</th><th>Jabatan</th>
    <th>Gaji Pokok</th><th>Transport</th><th>Makan</th><th>Lembur</th>
    <th>Pinjaman</th><th>PPh21</th><th>Gaji Bersih</th><th>Status</th>
</tr>
<?php $no=1; $grand=0; while ($r=$result->fetch_assoc()): $grand+=$r['gaji_bersih']; ?>
<tr>
    <td><?= $no++ ?></td>
    <td><?= $r['nik'] ?></td>
    <td><?= $r['nm_karyawan'] ?></td>
    <td><?= $r['nm_jabatan'] ?></td>
    <td><?= $r['gaji_pokok'] ?></td>
    <td><?= $r['tunj_transport'] ?></td>
    <td><?= $r['tunj_makan'] ?></td>
    <td><?= $r['total_lembur'] ?></td>
    <td><?= $r['total_pinjaman'] ?></td>
    <td><?= $r['pph21_sebulan'] ?></td>
    <td><?= $r['gaji_bersih'] ?></td>
    <td><?= $r['status_bayar'] ?></td>
</tr>
<?php endwhile; ?>
<tr><td colspan="10"><b>TOTAL</b></td><td><b><?= $grand ?></b></td><td></td></tr>
</table>
