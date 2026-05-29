<?php
require_once 'config/database.php';
require_login();
$page_title = 'Laporan Pinjaman';
require_once 'includes/header.php';

$result = $conn->query("SELECT p.*, k.nm_karyawan, k.nik, j.nm_jabatan
    FROM peminjaman p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    ORDER BY p.tanggal DESC");
?>
<div class="page-header">
    <div class="page-title"><h4>Laporan Pinjaman</h4><h6>Rekap data pinjaman karyawan</h6></div>
</div>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-primary">
                    <tr><th>No Pinjaman</th><th>NIK</th><th>Nama Karyawan</th><th>Jabatan</th><th>Tanggal</th><th>Besar Pinjaman</th><th>Keterangan</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php
                $tot_hutang=0; $tot_lunas=0;
                if ($result) while ($row=$result->fetch_assoc()):
                    if ($row['status_lunas']=='Hutang') $tot_hutang += $row['besar_pinjaman'];
                    else $tot_lunas += $row['besar_pinjaman'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($row['no_pinjaman']) ?></td>
                        <td><?= htmlspecialchars($row['nik']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td><?= formatRupiah($row['besar_pinjaman']) ?></td>
                        <td><?= htmlspecialchars($row['keterangan']) ?></td>
                        <td><span class="badges <?= $row['status_lunas']=='Lunas'?'bg-lightgreen':'bg-lightred' ?>"><?= $row['status_lunas'] ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold">
                    <tr><td colspan="5" class="text-end">Total Hutang</td><td class="text-danger"><?= formatRupiah($tot_hutang) ?></td><td colspan="2"></td></tr>
                    <tr><td colspan="5" class="text-end">Total Lunas</td><td class="text-success"><?= formatRupiah($tot_lunas) ?></td><td colspan="2"></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
