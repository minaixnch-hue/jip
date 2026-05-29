<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kd_kar  = sanitize($conn, $_POST['kd_karyawan']);
    $tanggal = sanitize($conn, $_POST['tanggal']);
    $jam_in  = sanitize($conn, $_POST['jam_masuk']);
    $jam_out = sanitize($conn, $_POST['jam_keluar']);
    $ket     = sanitize($conn, $_POST['keterangan']);
    $user    = current_user();
    $kd_user = $user['kd_user'] ?? '';

    // Hitung jumlah jam
    $jml_jam = (strtotime($jam_out) - strtotime($jam_in)) / 3600;
    if ($jml_jam < 0) $jml_jam = 0;
    $jml_jam = round($jml_jam);

    // Ambil gaji pokok untuk hitung tarif lembur (1/173 gaji pokok per jam)
    $kar = $conn->query("SELECT j.gaji_pokok FROM karyawan k JOIN jabatan j ON k.kd_jabatan=j.kd_jabatan WHERE k.kd_karyawan='$kd_kar'")->fetch_assoc();
    $gp = $kar ? $kar['gaji_pokok'] : 0;
    $uang_lembur = round($gp / 173); // tarif per jam lembur
    $total_upah  = $uang_lembur * $jml_jam;

    $stmt = $conn->prepare("INSERT INTO lembur (kd_karyawan,tanggal,jam_masuk,jam_keluar,jml_jam,uang_lembur,total_upah,keterangan,kd_user) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssiiiss", $kd_kar,$tanggal,$jam_in,$jam_out,$jml_jam,$uang_lembur,$total_upah,$ket,$kd_user);
    if ($stmt->execute()) {
        $_SESSION['msg'] = "Data lembur berhasil disimpan! Total upah: " . formatRupiah($total_upah);
    } else {
        $_SESSION['err'] = "Gagal: " . $stmt->error;
    }
    $stmt->close();
    redirect('lembur_list.php');
}

$page_title = 'Input Lembur';
require_once 'includes/header.php';
$karyawan_list = $conn->query("SELECT kd_karyawan, nm_karyawan FROM karyawan ORDER BY nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Input Lembur</h4><h6>Input data lembur karyawan</h6></div>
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
                    <div class="mb-3"><label>Tanggal Lembur <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="col-lg-6">
                    <div class="mb-3"><label>Jam Mulai Lembur</label>
                        <input type="time" name="jam_masuk" class="form-control" value="17:00"></div>
                    <div class="mb-3"><label>Jam Selesai Lembur</label>
                        <input type="time" name="jam_keluar" class="form-control" value="20:00"></div>
                    <div class="mb-3"><label>Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Alasan lembur..."></div>
                </div>
            </div>
            <div class="alert alert-info">
                <small><i class="fas fa-info-circle"></i> Tarif lembur dihitung otomatis: Gaji Pokok ÷ 173 per jam (sesuai ketentuan)</small>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="lembur_list.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
