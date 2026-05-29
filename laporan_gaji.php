<?php
require_once 'config/database.php';
require_login();

$page_title = 'Laporan Penggajian';
require_once 'includes/header.php';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT);

$result = $conn->query("SELECT p.*, k.kd_karyawan, k.nm_karyawan, k.nik, j.nm_jabatan
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    WHERE p.periode_penggajian='$periode'
    ORDER BY k.nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Laporan Penggajian</h4><h6>Rekap gaji karyawan per periode</h6></div>
    <div class="page-btn">
        <a href="export/export_penggajian.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-added">Export Excel</a>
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
        <h5 class="mb-3">Laporan Penggajian Periode <?= bulanIndonesia((int)$bulan) ?> <?= $tahun ?></h5>
        <div class="table-responsive">
            <table class="table table-bordered datatable">
                <thead class="table-primary">
                    <tr>
                        <th>No</th><th>NIK</th><th>Nama Karyawan</th><th>Jabatan</th>
                        <th>Gaji Pokok</th><th>Transport</th><th>Makan</th><th>Lembur</th>
                        <th>Pinjaman</th><th>PPh21</th><th>Gaji Bersih</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no=1; $grand=0; $tot_gp=0; $tot_lembur=0; $tot_pinjaman=0; $tot_pph=0; $tot_bersih=0;
                if ($result) while ($row = $result->fetch_assoc()):
                    $grand += $row['gaji_bersih'];
                    $tot_gp += $row['gaji_pokok'];
                    $tot_lembur += $row['total_lembur'];
                    $tot_pinjaman += $row['total_pinjaman'];
                    $tot_pph += $row['pph21_sebulan'];
                    $tot_bersih += $row['gaji_bersih'];
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nik']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= formatRupiah($row['gaji_pokok']) ?></td>
                        <td><?= formatRupiah($row['tunj_transport']) ?></td>
                        <td><?= formatRupiah($row['tunj_makan']) ?></td>
                        <td><?= formatRupiah($row['total_lembur']) ?></td>
                        <td class="text-danger"><?= formatRupiah($row['total_pinjaman']) ?></td>
                        <td class="text-danger"><?= formatRupiah($row['pph21_sebulan']) ?></td>
                        <td><strong><?= formatRupiah($row['gaji_bersih']) ?></strong></td>
                        <td><span class="badges <?= $row['status_bayar']=='Sudah'?'bg-lightgreen':'bg-lightyellow' ?>"><?= $row['status_bayar'] ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot class="table-secondary fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">TOTAL</td>
                        <td><?= formatRupiah($tot_gp) ?></td>
                        <td colspan="2">-</td>
                        <td><?= formatRupiah($tot_lembur) ?></td>
                        <td><?= formatRupiah($tot_pinjaman) ?></td>
                        <td><?= formatRupiah($tot_pph) ?></td>
                        <td><?= formatRupiah($tot_bersih) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
