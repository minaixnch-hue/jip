<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $kd  = sanitize($conn, $_POST['kd_ptkp']);
        $tot = (int)$_POST['total_ptkp'];
        $ket = sanitize($conn, $_POST['keterangan']);
        if ($conn->query("INSERT INTO ptkp (kd_ptkp,total_ptkp,keterangan) VALUES ('$kd',$tot,'$ket')")) {
            $_SESSION['msg'] = "Data PTKP berhasil ditambah!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    } elseif (isset($_POST['edit'])) {
        $id  = (int)$_POST['id_ptkp'];
        $kd  = sanitize($conn, $_POST['kd_ptkp']);
        $tot = (int)$_POST['total_ptkp'];
        $ket = sanitize($conn, $_POST['keterangan']);
        if ($conn->query("UPDATE ptkp SET kd_ptkp='$kd',total_ptkp=$tot,keterangan='$ket' WHERE id_ptkp=$id")) {
            $_SESSION['msg'] = "Data PTKP berhasil diupdate!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    }
    redirect('ptkp.php');
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($conn->query("DELETE FROM ptkp WHERE id_ptkp=$id")) {
        $_SESSION['msg'] = "Data PTKP dihapus!";
    } else {
        $_SESSION['err'] = "Gagal menghapus (mungkin masih digunakan): " . $conn->error;
    }
    redirect('ptkp.php');
}

$page_title = 'Manajemen PTKP';
require_once 'includes/header.php';
$result = $conn->query("SELECT p.*, (SELECT COUNT(*) FROM karyawan WHERE id_ptkp=p.id_ptkp) as jml_karyawan FROM ptkp p ORDER BY p.id_ptkp");
?>
<div class="page-header">
    <div class="page-title"><h4>Manajemen PTKP</h4><h6>Penghasilan Tidak Kena Pajak</h6></div>
    <div class="page-btn"><button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#addModal"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Tambah PTKP</button></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="alert alert-info">
            <small><i class="fas fa-info-circle"></i> PTKP adalah penghasilan yang tidak dikenakan pajak. TK = Tidak Kawin, K = Kawin. Angka menunjukkan jumlah tanggungan.</small>
        </div>
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>ID</th><th>Kode PTKP</th><th>Total PTKP / Tahun</th><th>Keterangan</th><th>Karyawan</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id_ptkp'] ?></td>
                        <td><strong><?= htmlspecialchars($row['kd_ptkp']) ?></strong></td>
                        <td><?= formatRupiah($row['total_ptkp']) ?></td>
                        <td><?= htmlspecialchars($row['keterangan']) ?></td>
                        <td><span class="badges bg-lightgreen"><?= $row['jml_karyawan'] ?></span></td>
                        <td>
                            <a class="me-3" href="#" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_ptkp'] ?>"><img src="assets/img/icons/edit.svg" alt="edit"></a>
                            <a href="ptkp.php?delete=<?= $row['id_ptkp'] ?>" onclick="return confirm('Hapus PTKP ini?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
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
    <div class="modal-header"><h5>Tambah PTKP</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <div class="modal-body">
        <div class="mb-3"><label>Kode PTKP (contoh: TK/0, K/1)</label><input type="text" name="kd_ptkp" class="form-control" required maxlength="12" placeholder="TK/0"></div>
        <div class="mb-3"><label>Total PTKP per Tahun (Rp)</label><input type="number" name="total_ptkp" class="form-control" required min="0"></div>
        <div class="mb-3"><label>Keterangan</label><input type="text" name="keterangan" class="form-control"></div>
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
<div class="modal fade" id="editModal<?= $row['id_ptkp'] ?>"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5>Edit PTKP</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <input type="hidden" name="id_ptkp" value="<?= $row['id_ptkp'] ?>">
    <div class="modal-body">
        <div class="mb-3"><label>Kode PTKP</label><input type="text" name="kd_ptkp" class="form-control" value="<?= htmlspecialchars($row['kd_ptkp']) ?>" required></div>
        <div class="mb-3"><label>Total PTKP per Tahun (Rp)</label><input type="number" name="total_ptkp" class="form-control" value="<?= $row['total_ptkp'] ?>" required></div>
        <div class="mb-3"><label>Keterangan</label><input type="text" name="keterangan" class="form-control" value="<?= htmlspecialchars($row['keterangan']) ?>"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="edit" class="btn btn-submit">Update</button>
    </div>
    </form>
</div></div></div>
<?php endwhile; ?>

<?php require_once 'includes/footer.php'; ?>
