<?php
require_once 'config/database.php';
require_level(1); // Admin only

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $kd  = sanitize($conn, $_POST['kd_user']);
        $kdk = sanitize($conn, $_POST['kd_karyawan']) ?: null;
        $nm  = sanitize($conn, $_POST['nm_user']);
        $un  = sanitize($conn, $_POST['username']);
        $pw  = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $lv  = (int)$_POST['level'];
        $kdk_val = $kdk ? "'$kdk'" : "NULL";
        if ($conn->query("INSERT INTO users (kd_user,kd_karyawan,nm_user,username,password,level) VALUES ('$kd',$kdk_val,'$nm','$un','$pw',$lv)")) {
            $_SESSION['msg'] = "User berhasil ditambah!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    } elseif (isset($_POST['edit'])) {
        $kd  = sanitize($conn, $_POST['kd_user']);
        $kdk = sanitize($conn, $_POST['kd_karyawan']) ?: null;
        $nm  = sanitize($conn, $_POST['nm_user']);
        $un  = sanitize($conn, $_POST['username']);
        $lv  = (int)$_POST['level'];
        $kdk_val = $kdk ? "'$kdk'" : "NULL";
        $sql = "UPDATE users SET kd_karyawan=$kdk_val,nm_user='$nm',username='$un',level=$lv";
        if (!empty($_POST['password'])) {
            $pw = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql .= ",password='$pw'";
        }
        $sql .= " WHERE kd_user='$kd'";
        if ($conn->query($sql)) {
            $_SESSION['msg'] = "User berhasil diupdate!";
        } else {
            $_SESSION['err'] = "Gagal: " . $conn->error;
        }
    }
    redirect('users.php');
}

if (isset($_GET['delete'])) {
    $kd = sanitize($conn, $_GET['delete']);
    $me = current_user();
    if ($kd == $me['kd_user']) {
        $_SESSION['err'] = "Tidak bisa menghapus akun sendiri!";
    } else {
        $conn->query("DELETE FROM users WHERE kd_user='$kd'");
        $_SESSION['msg'] = "User berhasil dihapus!";
    }
    redirect('users.php');
}

$page_title = 'Manajemen User';
require_once 'includes/header.php';
$result  = $conn->query("SELECT u.*, k.nm_karyawan FROM users u LEFT JOIN karyawan k ON u.kd_karyawan=k.kd_karyawan ORDER BY u.level ASC");
$kar_list= $conn->query("SELECT kd_karyawan, nm_karyawan FROM karyawan ORDER BY nm_karyawan");
$levels  = [1=>'Admin',2=>'HRD',3=>'Accounting & Finance',4=>'Direktur',5=>'Karyawan'];
?>
<div class="page-header">
    <div class="page-title"><h4>Manajemen User</h4><h6>Kelola akun pengguna sistem</h6></div>
    <div class="page-btn"><button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#addModal"><img src="assets/img/icons/plus.svg" alt="img" class="me-1">Tambah User</button></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>Kode</th><th>Nama User</th><th>Username</th><th>Level / Hak Akses</th><th>Karyawan Terkait</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['kd_user']) ?></td>
                        <td><?= htmlspecialchars($row['nm_user']) ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= $levels[$row['level']] ?? 'Level '.$row['level'] ?></td>
                        <td><?= $row['nm_karyawan'] ?? '<em class="text-muted">-</em>' ?></td>
                        <td>
                            <a class="me-3" href="#" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['kd_user'] ?>"><img src="assets/img/icons/edit.svg" alt="edit"></a>
                            <a href="users.php?delete=<?= $row['kd_user'] ?>" onclick="return confirm('Hapus user ini?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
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
    <div class="modal-header"><h5>Tambah User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <div class="modal-body">
        <div class="mb-3"><label>Kode User (max 3 karakter)</label><input type="text" name="kd_user" class="form-control" maxlength="3" required placeholder="U05"></div>
        <div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nm_user" class="form-control" required></div>
        <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" required></div>
        <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <div class="mb-3"><label>Level / Hak Akses</label>
            <select name="level" class="form-control">
                <?php foreach($levels as $lv=>$nm): ?><option value="<?= $lv ?>"><?= $nm ?></option><?php endforeach; ?>
            </select></div>
        <div class="mb-3"><label>Karyawan Terkait (opsional)</label>
            <select name="kd_karyawan" class="form-control">
                <option value="">-- Tidak Ada --</option>
                <?php $kar_list->data_seek(0); while($k=$kar_list->fetch_assoc()): ?>
                <option value="<?= $k['kd_karyawan'] ?>"><?= $k['kd_karyawan'] ?> - <?= htmlspecialchars($k['nm_karyawan']) ?></option>
                <?php endwhile; ?>
            </select></div>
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
<div class="modal fade" id="editModal<?= $row['kd_user'] ?>"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5>Edit User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST">
    <input type="hidden" name="kd_user" value="<?= $row['kd_user'] ?>">
    <div class="modal-body">
        <div class="mb-3"><label>Kode User</label><input type="text" class="form-control" value="<?= htmlspecialchars($row['kd_user']) ?>" readonly></div>
        <div class="mb-3"><label>Nama Lengkap</label><input type="text" name="nm_user" class="form-control" value="<?= htmlspecialchars($row['nm_user']) ?>" required></div>
        <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" value="<?= htmlspecialchars($row['username']) ?>" required></div>
        <div class="mb-3"><label>Password Baru (kosongkan jika tidak diubah)</label><input type="password" name="password" class="form-control"></div>
        <div class="mb-3"><label>Level / Hak Akses</label>
            <select name="level" class="form-control">
                <?php foreach($levels as $lv=>$nm): ?><option value="<?= $lv ?>" <?= $lv==$row['level']?'selected':'' ?>><?= $nm ?></option><?php endforeach; ?>
            </select></div>
        <div class="mb-3"><label>Karyawan Terkait</label>
            <select name="kd_karyawan" class="form-control">
                <option value="">-- Tidak Ada --</option>
                <?php $kar_list->data_seek(0); while($k=$kar_list->fetch_assoc()): ?>
                <option value="<?= $k['kd_karyawan'] ?>" <?= $k['kd_karyawan']==$row['kd_karyawan']?'selected':'' ?>><?= $k['kd_karyawan'] ?> - <?= htmlspecialchars($k['nm_karyawan']) ?></option>
                <?php endwhile; ?>
            </select></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="edit" class="btn btn-submit">Update</button>
    </div>
    </form>
</div></div></div>
<?php endwhile; ?>

<?php require_once 'includes/footer.php'; ?>
