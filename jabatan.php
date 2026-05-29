<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $kd = sanitize($conn, $_POST['kd_jabatan']);
        $nm = sanitize($conn, $_POST['nm_jabatan']);
        $gp = (int)$_POST['gaji_pokok'];
        $ut = (int)$_POST['uang_transport'];
        $um = (int)$_POST['uang_makan'];
        if ($conn->query("INSERT INTO jabatan (kd_jabatan,nm_jabatan,gaji_pokok,uang_transport,uang_makan) VALUES ('$kd','$nm',$gp,$ut,$um)")) {
            $_SESSION['msg'] = "Data jabatan berhasil ditambah!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    } elseif (isset($_POST['edit'])) {
        $kd = sanitize($conn, $_POST['kd_jabatan']);
        $nm = sanitize($conn, $_POST['nm_jabatan']);
        $gp = (int)$_POST['gaji_pokok'];
        $ut = (int)$_POST['uang_transport'];
        $um = (int)$_POST['uang_makan'];
        if ($conn->query("UPDATE jabatan SET nm_jabatan='$nm',gaji_pokok=$gp,uang_transport=$ut,uang_makan=$um WHERE kd_jabatan='$kd'")) {
            $_SESSION['msg'] = "Data jabatan berhasil diupdate!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    }
    redirect('jabatan.php');
}

if (isset($_GET['delete'])) {
    $kd = sanitize($conn, $_GET['delete']);
    if ($conn->query("DELETE FROM jabatan WHERE kd_jabatan='$kd'")) {
        $_SESSION['msg'] = "Data jabatan berhasil dihapus!";
    } else {
        $_SESSION['err'] = "Gagal menghapus: " . $conn->error;
    }
    redirect('jabatan.php');
}

$page_title = 'Manajemen Jabatan';
require_once 'includes/header.php';
$result = $conn->query("SELECT j.*, (SELECT COUNT(*) FROM karyawan WHERE kd_jabatan=j.kd_jabatan) as jumlah_karyawan FROM jabatan j ORDER BY j.gaji_pokok DESC");
?>
<div class="page-header">
    <div class="page-title"><h4>Data Jabatan</h4><h6>Kelola data jabatan dan komponen gaji</h6></div>
    <div class="page-btn"><button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#addModal"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Tambah Jabatan</button></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>Kode</th><th>Nama Jabatan</th><th>Gaji Pokok</th><th>Uang Transport</th><th>Uang Makan</th><th>Total</th><th>Karyawan</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): $total = $row['gaji_pokok']+$row['uang_transport']+$row['uang_makan']; ?>
                    <tr>
                        <td><?= htmlspecialchars($row['kd_jabatan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_jabatan']) ?></td>
                        <td><?= formatRupiah($row['gaji_pokok']) ?></td>
                        <td><?= formatRupiah($row['uang_transport']) ?></td>
                        <td><?= formatRupiah($row['uang_makan']) ?></td>
                        <td><strong><?= formatRupiah($total) ?></strong></td>
                        <td><span class="badges bg-lightgreen"><?= $row['jumlah_karyawan'] ?></span></td>
                        <td>
                            <a class="me-3" href="#" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['kd_jabatan'] ?>"><img src="assets/img/icons/edit.svg" alt="edit"></a>
                            <a href="jabatan.php?delete=<?= $row['kd_jabatan'] ?>" onclick="return confirm('Hapus jabatan ini?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5>Tambah Jabatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <div class="modal-body">
        <div class="mb-3"><label>Kode Jabatan</label><input type="text" name="kd_jabatan" class="form-control" maxlength="4" required placeholder="JBT1"></div>
        <div class="mb-3"><label>Nama Jabatan</label><input type="text" name="nm_jabatan" class="form-control" required></div>
        <div class="mb-3"><label>Gaji Pokok</label><input type="number" name="gaji_pokok" class="form-control" required min="0"></div>
        <div class="mb-3"><label>Uang Transport</label><input type="number" name="uang_transport" class="form-control" required min="0"></div>
        <div class="mb-3"><label>Uang Makan</label><input type="number" name="uang_makan" class="form-control" required min="0"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="add" class="btn btn-submit">Simpan</button>
    </div>
    </form>
</div></div></div>

<?php
$result->data_seek(0);
while ($row = $result->fetch_assoc()):
?>
<div class="modal fade" id="editModal<?= $row['kd_jabatan'] ?>"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5>Edit Jabatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <input type="hidden" name="kd_jabatan" value="<?= $row['kd_jabatan'] ?>">
    <div class="modal-body">
        <div class="mb-3"><label>Kode Jabatan</label><input type="text" class="form-control" value="<?= htmlspecialchars($row['kd_jabatan']) ?>" readonly></div>
        <div class="mb-3"><label>Nama Jabatan</label><input type="text" name="nm_jabatan" class="form-control" value="<?= htmlspecialchars($row['nm_jabatan']) ?>" required></div>
        <div class="mb-3"><label>Gaji Pokok</label><input type="number" name="gaji_pokok" class="form-control" value="<?= $row['gaji_pokok'] ?>" required></div>
        <div class="mb-3"><label>Uang Transport</label><input type="number" name="uang_transport" class="form-control" value="<?= $row['uang_transport'] ?>" required></div>
        <div class="mb-3"><label>Uang Makan</label><input type="number" name="uang_makan" class="form-control" value="<?= $row['uang_makan'] ?>" required></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="edit" class="btn btn-submit">Update</button>
    </div>
    </form>
</div></div></div>
<?php endwhile; ?>

<?php require_once 'includes/footer.php'; ?>
