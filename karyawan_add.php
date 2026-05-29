<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kd     = sanitize($conn, $_POST['kd_karyawan']);
    $nik    = sanitize($conn, $_POST['nik']);
    $nm     = sanitize($conn, $_POST['nm_karyawan']);
    $jabatan= sanitize($conn, $_POST['kd_jabatan']);
    $kelamin= sanitize($conn, $_POST['kelamin']);
    $agama  = sanitize($conn, $_POST['agama']);
    $alamat = sanitize($conn, $_POST['alamat']);
    $telp   = sanitize($conn, $_POST['no_telp']);
    $tlahir = sanitize($conn, $_POST['tempat_lahir']);
    $tgl    = sanitize($conn, $_POST['tgl_lahir']);
    $skawin = sanitize($conn, $_POST['status_kawin']);
    $anak   = (int)$_POST['jumlah_anak'];
    $ptkp   = (int)$_POST['id_ptkp'];
    $masuk  = sanitize($conn, $_POST['tgl_masuk']);

    $stmt = $conn->prepare("INSERT INTO karyawan (kd_karyawan,nik,nm_karyawan,kd_jabatan,kelamin,agama,alamat,no_telp,tempat_lahir,tgl_lahir,status_kawin,jumlah_anak,id_ptkp,tgl_masuk) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("sssssssssssiis", $kd,$nik,$nm,$jabatan,$kelamin,$agama,$alamat,$telp,$tlahir,$tgl,$skawin,$anak,$ptkp,$masuk);
    if ($stmt->execute()) {
        $_SESSION['msg'] = "Data karyawan berhasil ditambah!";
        redirect('karyawan_list.php');
    } else {
        $_SESSION['err'] = "Gagal: " . $stmt->error;
    }
    $stmt->close();
}

$page_title = 'Tambah Karyawan';
require_once 'includes/header.php';
$jabatan_list = $conn->query("SELECT * FROM jabatan ORDER BY nm_jabatan ASC");
$ptkp_list    = $conn->query("SELECT * FROM ptkp ORDER BY id_ptkp ASC");
?>
<div class="page-header">
    <div class="page-title"><h4>Tambah Karyawan</h4><h6>Input data karyawan baru</h6></div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="row">
                <div class="col-lg-6">
                    <div class="mb-3"><label>Kode Karyawan <span class="text-danger">*</span></label>
                        <input type="text" name="kd_karyawan" class="form-control" maxlength="5" required placeholder="K0001"></div>
                    <div class="mb-3"><label>NIK <span class="text-danger">*</span></label>
                        <input type="text" name="nik" class="form-control" required></div>
                    <div class="mb-3"><label>Nama Karyawan <span class="text-danger">*</span></label>
                        <input type="text" name="nm_karyawan" class="form-control" required></div>
                    <div class="mb-3"><label>Jabatan</label>
                        <select name="kd_jabatan" class="form-control">
                            <option value="">-- Pilih Jabatan --</option>
                            <?php while($j=$jabatan_list->fetch_assoc()): ?>
                            <option value="<?= $j['kd_jabatan'] ?>"><?= $j['nm_jabatan'] ?> (<?= formatRupiah($j['gaji_pokok']) ?>)</option>
                            <?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Jenis Kelamin</label>
                        <select name="kelamin" class="form-control">
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select></div>
                    <div class="mb-3"><label>Agama</label>
                        <select name="agama" class="form-control">
                            <option>Islam</option><option>Kristen</option><option>Katolik</option>
                            <option>Hindu</option><option>Buddha</option><option>Konghucu</option>
                        </select></div>
                    <div class="mb-3"><label>Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="col-lg-6">
                    <div class="mb-3"><label>No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control"></div>
                    <div class="mb-3"><label>Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control"></div>
                    <div class="mb-3"><label>Tanggal Lahir</label>
                        <input type="date" name="tgl_lahir" class="form-control"></div>
                    <div class="mb-3"><label>Status Kawin</label>
                        <select name="status_kawin" class="form-control">
                            <option value="Belum Kawin">Belum Kawin</option>
                            <option value="Kawin">Kawin</option>
                        </select></div>
                    <div class="mb-3"><label>Jumlah Anak</label>
                        <input type="number" name="jumlah_anak" class="form-control" min="0" value="0"></div>
                    <div class="mb-3"><label>PTKP</label>
                        <select name="id_ptkp" class="form-control">
                            <?php while($p=$ptkp_list->fetch_assoc()): ?>
                            <option value="<?= $p['id_ptkp'] ?>"><?= $p['kd_ptkp'] ?> - <?= $p['keterangan'] ?></option>
                            <?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Tanggal Masuk <span class="text-danger">*</span></label>
                        <input type="date" name="tgl_masuk" class="form-control" required></div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="karyawan_list.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
