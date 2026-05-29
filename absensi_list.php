<?php
require_once 'config/database.php';
require_login();

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM absensi WHERE id=$id");
    $_SESSION['msg'] = "Data absensi dihapus!";
    redirect('absensi_list.php');
}

$page_title = 'Data Absensi';
require_once 'includes/header.php';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');

$result = $conn->query("SELECT a.*, k.nm_karyawan, k.kd_karyawan
    FROM absensi a
    JOIN karyawan k ON a.kd_karyawan = k.kd_karyawan
    WHERE MONTH(a.tanggal)=$bulan AND YEAR(a.tanggal)=$tahun
    ORDER BY a.tanggal DESC, k.nm_karyawan ASC");

$statusLabel = ['0'=>'Hadir','1'=>'Izin','2'=>'Sakit','3'=>'Alpha'];
$statusClass  = ['0'=>'bg-lightgreen','1'=>'bg-lightyellow','2'=>'bg-lightblue','3'=>'bg-lightred'];
?>
<div class="page-header">
    <div class="page-title"><h4>Data Absensi</h4><h6>Rekap kehadiran karyawan</h6></div>
    <div class="page-btn"><a href="absensi_add.php" class="btn btn-added"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Input Absensi</a></div>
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
            <div class="col-auto"><button type="submit" class="btn btn-submit">Filter</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>No</th><th>Tanggal</th><th>Karyawan</th><th>Jam Masuk</th><th>Jam Keluar</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php $no=1; while ($row = $result->fetch_assoc()): $s=$row['status_masuk']; ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['jam_masuk'] ?: '-' ?></td>
                        <td><?= $row['jam_keluar'] ?: '-' ?></td>
                        <td><span class="badges <?= $statusClass[$s]??'bg-lightblue' ?>"><?= $statusLabel[$s]??'Hadir' ?></span></td>
                        <td><?= htmlspecialchars($row['keterangan']) ?></td>
                        <td><a href="absensi_list.php?delete=<?= $row['id'] ?>" onclick="return confirm('Hapus?')"><img src="assets/img/icons/delete.svg" alt="delete"></a></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
