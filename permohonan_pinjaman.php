<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user   = current_user();
    $kd_kar = sanitize($conn, $_POST['kd_karyawan']);
    $tgl    = sanitize($conn, $_POST['timedate']);
    $bp     = (int)$_POST['besar_pinjaman'];
    $ket    = sanitize($conn, $_POST['keterangan']);
    $ku     = $user['kd_user'] ?? '';

    $stmt = $conn->prepare("INSERT INTO permohonan_pinjaman (kd_karyawan,timedate,besar_pinjaman,keterangan,user) VALUES (?,?,?,?,?)");
    $stmt->bind_param("ssiis", $kd_kar,$tgl,$bp,$ket,$ku);
    if ($stmt->execute()) {
        $_SESSION['msg'] = "Permohonan pinjaman berhasil diajukan!";
    } else {
        $_SESSION['err'] = "Gagal: " . $stmt->error;
    }
    $stmt->close();
    redirect('peminjaman.php');
}

$page_title = 'Permohonan Pinjaman';
require_once 'includes/header.php';
$karyawan_list = $conn->query("SELECT kd_karyawan, nm_karyawan FROM karyawan ORDER BY nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Permohonan Pinjaman</h4><h6>Ajukan permohonan pinjaman karyawan</h6></div>
</div>
<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-lg-6">
                    <div class="mb-3"><label>Karyawan <span class="text-danger">*</span></label>
                        <select name="kd_karyawan" class="form-control" required>
                            <option value="">-- Pilih Karyawan --</option>
                            <?php while($k=$karyawan_list->fetch_assoc()): ?>
                            <option value="<?= $k['kd_karyawan'] ?>"><?= $k['kd_karyawan'] ?> - <?= htmlspecialchars($k['nm_karyawan']) ?></option>
                            <?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Tanggal Permohonan</label>
                        <input type="date" name="timedate" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="col-lg-6">
                    <div class="mb-3"><label>Besar Pinjaman (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="besar_pinjaman" class="form-control" required min="100000" step="100000"></div>
                    <div class="mb-3"><label>Keterangan / Keperluan</label>
                        <textarea name="keterangan" class="form-control" rows="3"></textarea></div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="peminjaman.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">Ajukan Permohonan</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
