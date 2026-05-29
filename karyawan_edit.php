<?php
require_once 'config/database.php';
require_login();

$kd = sanitize($conn, $_GET['id'] ?? '');
$karyawan = $conn->query("SELECT * FROM karyawan WHERE kd_karyawan='$kd'")->fetch_assoc();
if (!$karyawan) { $_SESSION['err'] = "Karyawan tidak ditemukan!"; redirect('karyawan_list.php'); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nm        = sanitize($conn, $_POST['nm_karyawan']);
    $jabatan   = sanitize($conn, $_POST['kd_jabatan']);
    $kelamin   = sanitize($conn, $_POST['kelamin']);
    $agama     = sanitize($conn, $_POST['agama']);
    $alamat    = sanitize($conn, $_POST['alamat']);
    $telp      = sanitize($conn, $_POST['no_telp']);
    $tlahir    = sanitize($conn, $_POST['tempat_lahir']);
    $tgl       = sanitize($conn, $_POST['tgl_lahir']);
    $skawin    = sanitize($conn, $_POST['status_kawin']);
    $anak      = (int)$_POST['jumlah_anak'];
    $ptkp      = (int)$_POST['id_ptkp'];
    $masuk     = sanitize($conn, $_POST['tgl_masuk']);
    $rekening  = sanitize($conn, $_POST['no_rekening'] ?? '');
    $namaBank  = sanitize($conn, $_POST['nama_bank']   ?? '');

    $stmt = $conn->prepare("UPDATE karyawan SET nm_karyawan=?,kd_jabatan=?,kelamin=?,agama=?,alamat=?,no_telp=?,tempat_lahir=?,tgl_lahir=?,status_kawin=?,jumlah_anak=?,id_ptkp=?,tgl_masuk=?,no_rekening=?,nama_bank=? WHERE kd_karyawan=?");
    $stmt->bind_param("sssssssssiissss", $nm,$jabatan,$kelamin,$agama,$alamat,$telp,$tlahir,$tgl,$skawin,$anak,$ptkp,$masuk,$rekening,$namaBank,$kd);
    if ($stmt->execute()) {
        $_SESSION['msg'] = "Data karyawan berhasil diupdate!";
        redirect('karyawan_list.php');
    } else {
        $_SESSION['err'] = "Gagal: " . $stmt->error;
    }
    $stmt->close();
}

$page_title = 'Edit Karyawan';
require_once 'includes/header.php';
$jabatan_list = $conn->query("SELECT * FROM jabatan ORDER BY nm_jabatan ASC");
$ptkp_list    = $conn->query("SELECT * FROM ptkp ORDER BY id_ptkp ASC");
?>
<div class="page-header">
    <div class="page-title"><h4>Edit Karyawan</h4><h6>Update data karyawan: <?= htmlspecialchars($karyawan['nm_karyawan']) ?></h6></div>
</div>
<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-lg-6">
                    <div class="mb-3"><label>Kode Karyawan</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($karyawan['kd_karyawan']) ?>" readonly></div>
                    <div class="mb-3"><label>NIK</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($karyawan['nik']) ?>" readonly></div>
                    <div class="mb-3"><label>Nama Karyawan</label>
                        <input type="text" name="nm_karyawan" class="form-control" value="<?= htmlspecialchars($karyawan['nm_karyawan']) ?>" required></div>
                    <div class="mb-3"><label>Jabatan</label>
                        <select name="kd_jabatan" class="form-control">
                            <option value="">-- Pilih Jabatan --</option>
                            <?php while($j=$jabatan_list->fetch_assoc()): ?>
                            <option value="<?= $j['kd_jabatan'] ?>" <?= $j['kd_jabatan']==$karyawan['kd_jabatan']?'selected':'' ?>><?= $j['nm_jabatan'] ?></option>
                            <?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Jenis Kelamin</label>
                        <select name="kelamin" class="form-control">
                            <option <?= $karyawan['kelamin']=='Laki-laki'?'selected':'' ?>>Laki-laki</option>
                            <option <?= $karyawan['kelamin']=='Perempuan'?'selected':'' ?>>Perempuan</option>
                        </select></div>
                    <div class="mb-3"><label>Agama</label>
                        <select name="agama" class="form-control">
                            <?php foreach(['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu'] as $ag): ?>
                            <option <?= $karyawan['agama']==$ag?'selected':'' ?>><?= $ag ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="mb-3"><label>Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($karyawan['alamat']) ?></textarea></div>
                </div>
                <div class="col-lg-6">
                    <div class="mb-3"><label>No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($karyawan['no_telp']) ?>"></div>
                    <div class="mb-3"><label>Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control" value="<?= htmlspecialchars($karyawan['tempat_lahir']) ?>"></div>
                    <div class="mb-3"><label>Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control" value="<?= $karyawan['tgl_lahir'] ?>"></div>
                    <div class="mb-3"><label>Status Kawin</label>
                        <select name="status_kawin" class="form-control">
                            <option <?= $karyawan['status_kawin']=='Belum Kawin'?'selected':'' ?> value="Belum Kawin">Belum Kawin</option>
                            <option <?= $karyawan['status_kawin']=='Kawin'?'selected':'' ?> value="Kawin">Kawin</option>
                        </select></div>
                    <div class="mb-3"><label>Jumlah Anak</label>
                        <input type="number" name="jumlah_anak" class="form-control" min="0" value="<?= $karyawan['jumlah_anak'] ?>"></div>
                    <div class="mb-3"><label>PTKP</label>
                        <select name="id_ptkp" class="form-control">
                            <?php while($p=$ptkp_list->fetch_assoc()): ?>
                            <option value="<?= $p['id_ptkp'] ?>" <?= $p['id_ptkp']==$karyawan['id_ptkp']?'selected':'' ?>><?= $p['kd_ptkp'] ?> - <?= $p['keterangan'] ?></option>
                            <?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Tanggal Masuk</label>
                        <input type="date" name="tgl_masuk" class="form-control" value="<?= $karyawan['tgl_masuk'] ?>"></div>

                    <!-- ====== INFO REKENING BANK (Midtrans) ====== -->
                    <hr>
                    <div class="alert alert-info py-2 mb-3" style="font-size:13px;">
                        <i class="fas fa-university me-1"></i> <strong>Data Rekening Bank</strong> — diperlukan untuk Transfer Gaji via Midtrans
                    </div>
                    <div class="mb-3"><label>No. Rekening Bank</label>
                        <input type="text" name="no_rekening" class="form-control"
                               value="<?= htmlspecialchars($karyawan['no_rekening'] ?? '') ?>"
                               placeholder="Contoh: 1234567890"></div>
                    <div class="mb-3"><label>Nama Bank</label>
                        <select name="nama_bank" class="form-control">
                            <option value="">-- Pilih Bank --</option>
                            <?php foreach (['BCA','BNI','BRI','Mandiri','CIMB','Danamon','Permata','BSI','BTN','OCBC','Mega'] as $bnk): ?>
                            <option value="<?= $bnk ?>" <?= ($karyawan['nama_bank'] ?? '')===$bnk?'selected':'' ?>><?= $bnk ?></option>
                            <?php endforeach; ?>
                        </select></div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="karyawan_list.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">Update</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
