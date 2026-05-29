<?php
require_once 'config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user    = current_user();
    $kd_user = $user['kd_user'] ?? '';

    $kd_karyawan = $_POST['kd_karyawan'] ?? [];
    $tanggal     = $_POST['tanggal'] ?? [];
    $jam_masuk   = $_POST['jam_masuk'] ?? [];
    $jam_keluar  = $_POST['jam_keluar'] ?? [];
    $status_masuk= $_POST['status_masuk'] ?? [];
    $keterangan  = $_POST['keterangan'] ?? [];

    $stmt = $conn->prepare("INSERT INTO absensi (kd_karyawan,tanggal,jam_masuk,jam_keluar,status_masuk,keterangan,kd_user) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE jam_masuk=VALUES(jam_masuk),jam_keluar=VALUES(jam_keluar),status_masuk=VALUES(status_masuk),keterangan=VALUES(keterangan)");

    $saved = 0;
    $errors = 0;
    foreach ($kd_karyawan as $i => $kd_kar) {
        $kd_kar  = sanitize($conn, $kd_kar);
        $tgl     = sanitize($conn, $tanggal[$i] ?? '');
        if ($tgl === '') {
            continue;
        }
        $jam_in  = sanitize($conn, $jam_masuk[$i] ?? '');
        $jam_out = sanitize($conn, $jam_keluar[$i] ?? '');
        $status  = sanitize($conn, $status_masuk[$i] ?? '0');
        $ket     = sanitize($conn, $keterangan[$i] ?? '');

        $jam_in  = $jam_in !== '' ? $jam_in : null;
        $jam_out = $jam_out !== '' ? $jam_out : null;
        $ket     = $ket !== '' ? $ket : null;

        $stmt->bind_param("sssssss", $kd_kar,$tgl,$jam_in,$jam_out,$status,$ket,$kd_user);
        if ($stmt->execute()) {
            $saved++;
        } else {
            $errors++;
        }
    }
    $stmt->close();

    if ($errors === 0) {
        $_SESSION['msg'] = "Data absensi berhasil disimpan! ($saved baris)";
    } else {
        $_SESSION['err'] = "Sebagian data gagal disimpan. Berhasil: $saved, Gagal: $errors";
    }
    redirect('absensi_list.php');
}

$page_title = 'Input Absensi';
require_once 'includes/header.php';
$karyawan_list = $conn->query("SELECT kd_karyawan, nm_karyawan FROM karyawan ORDER BY nm_karyawan");
$status_options = ['0' => 'Hadir', '1' => 'Izin', '2' => 'Sakit', '3' => 'Alpha'];
?>
<div class="page-header">
    <div class="page-title"><h4>Input Absensi</h4><h6>Input data kehadiran karyawan</h6></div>
</div>
<div class="card">
    <div class="card-body">
        <form method="POST">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Karyawan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Jam Masuk</th>
                            <th>Jam Keluar</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no=1; while($k=$karyawan_list->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <?= $k['kd_karyawan'] ?> - <?= htmlspecialchars($k['nm_karyawan']) ?>
                                <input type="hidden" name="kd_karyawan[]" value="<?= $k['kd_karyawan'] ?>">
                            </td>
                            <td><input type="date" name="tanggal[]" class="form-control" value="<?= date('Y-m-d') ?>"></td>
                            <td>
                                <select name="status_masuk[]" class="form-control">
                                    <?php foreach ($status_options as $val => $label): ?>
                                    <option value="<?= $val ?>" <?= $val==='0'?'selected':'' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="time" name="jam_masuk[]" class="form-control" value="08:00"></td>
                            <td><input type="time" name="jam_keluar[]" class="form-control" value="17:00"></td>
                            <td><input type="text" name="keterangan[]" class="form-control"></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <a href="absensi_list.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
