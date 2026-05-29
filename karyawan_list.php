<?php
require_once 'config/database.php';
require_login();

if (isset($_GET['delete'])) {
    $kd = sanitize($conn, $_GET['delete']);
    if ($conn->query("DELETE FROM karyawan WHERE kd_karyawan='$kd'")) {
        $_SESSION['msg'] = "Data karyawan berhasil dihapus!";
    } else {
        $_SESSION['err'] = "Gagal menghapus: " . $conn->error;
    }
    redirect('karyawan_list.php');
}

$page_title = 'Daftar Karyawan';
require_once 'includes/header.php';

$result = $conn->query("SELECT k.*, j.nm_jabatan, j.gaji_pokok, p.kd_ptkp
    FROM karyawan k
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN ptkp p ON k.id_ptkp = p.id_ptkp
    ORDER BY k.kd_karyawan ASC");
?>
<div class="page-header">
    <div class="page-title"><h4>Daftar Karyawan</h4><h6>Kelola data karyawan</h6></div>
    <div class="page-btn"><a href="karyawan_add.php" class="btn btn-added"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Tambah Karyawan</a></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>Kode</th><th>NIK</th><th>Nama Karyawan</th><th>Jabatan</th>
                        <th>Kelamin</th><th>Status Kawin</th><th>PTKP</th><th>Tgl Masuk</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['kd_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nik']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= $row['kelamin'] ?></td>
                        <td><?= $row['status_kawin'] ?></td>
                        <td><?= $row['kd_ptkp'] ?? '-' ?></td>
                        <td><?= formatDate($row['tgl_masuk']) ?></td>
                        <td>
                            <a class="me-3" href="karyawan_edit.php?id=<?= $row['kd_karyawan'] ?>"><img src="assets/img/icons/edit.svg" alt="edit"></a>
                            <a href="karyawan_list.php?delete=<?= $row['kd_karyawan'] ?>" onclick="return confirm('Hapus karyawan ini?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
