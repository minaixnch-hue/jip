<?php
require_once 'config/database.php';
require_login();

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM lembur WHERE id=$id");
    $_SESSION['msg'] = "Data lembur dihapus!";
    redirect('lembur_list.php');
}

$page_title = 'Data Lembur';
require_once 'includes/header.php';
$result = $conn->query("SELECT l.*, k.nm_karyawan FROM lembur l JOIN karyawan k ON l.kd_karyawan=k.kd_karyawan ORDER BY l.tanggal DESC");
?>
<div class="page-header">
    <div class="page-title"><h4>Data Lembur</h4><h6>Rekap lembur karyawan</h6></div>
    <div class="page-btn"><a href="lembur_add.php" class="btn btn-added"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Input Lembur</a></div>
</div>
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>No</th><th>Karyawan</th><th>Tanggal</th><th>Jam Masuk</th><th>Jam Keluar</th><th>Jml Jam</th><th>Tarif/Jam</th><th>Total Upah</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php $no=1; while ($row=$result->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                    <td><?= formatDate($row['tanggal']) ?></td>
                    <td><?= $row['jam_masuk'] ?></td>
                    <td><?= $row['jam_keluar'] ?></td>
                    <td><?= $row['jml_jam'] ?> jam</td>
                    <td><?= formatRupiah($row['uang_lembur']) ?></td>
                    <td><strong><?= formatRupiah($row['total_upah']) ?></strong></td>
                    <td>
                        <a href="lembur_list.php?delete=<?= $row['id'] ?>" onclick="return confirm('Hapus?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
