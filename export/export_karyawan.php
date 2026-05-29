<?php
require_once '../config/database.php';
require_login();

$result = $conn->query("SELECT k.*, j.nm_jabatan, j.gaji_pokok, j.uang_transport, j.uang_makan, p.kd_ptkp
    FROM karyawan k
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN ptkp p ON k.id_ptkp = p.id_ptkp
    ORDER BY k.kd_karyawan");

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename=DataKaryawan.xls');
?>
<table border="1">
<tr><th colspan="10">DATA KARYAWAN</th></tr>
<tr><th>Kode</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th>Kelamin</th><th>Agama</th><th>Status Kawin</th><th>Anak</th><th>PTKP</th><th>Tgl Masuk</th></tr>
<?php while ($r=$result->fetch_assoc()): ?>
<tr>
    <td><?= $r['kd_karyawan'] ?></td>
    <td><?= $r['nik'] ?></td>
    <td><?= $r['nm_karyawan'] ?></td>
    <td><?= $r['nm_jabatan'] ?></td>
    <td><?= $r['kelamin'] ?></td>
    <td><?= $r['agama'] ?></td>
    <td><?= $r['status_kawin'] ?></td>
    <td><?= $r['jumlah_anak'] ?></td>
    <td><?= $r['kd_ptkp'] ?></td>
    <td><?= $r['tgl_masuk'] ?></td>
</tr>
<?php endwhile; ?>
</table>
