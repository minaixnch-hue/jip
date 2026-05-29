<?php
require_once 'config/database.php';
require_login();

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-$bulan";

if (isset($_POST['hitung'])) {
    $bulan = str_pad((int)$_POST['bulan'], 2, '0', STR_PAD_LEFT);
    $tahun = (int)$_POST['tahun'];
    $periode = "$tahun-$bulan";
    $user = current_user();
    $kd_user = $user['kd_user'] ?? '';

    $karyawan_list = $conn->query("SELECT k.*, j.gaji_pokok, j.uang_transport, j.uang_makan, p.total_ptkp
        FROM karyawan k
        JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
        JOIN ptkp p ON k.id_ptkp = p.id_ptkp");

    $count = 0;
    while ($kar = $karyawan_list->fetch_assoc()) {
        $kd = $kar['kd_karyawan'];
        // Cek sudah ada
        $cek = $conn->query("SELECT no_pph21 FROM pph21 WHERE kd_karyawan='$kd' AND periode_gaji='$periode'");
        if ($cek && $cek->num_rows > 0) continue;

        $gp  = (int)$kar['gaji_pokok'];
        $utr = (int)$kar['uang_transport'];
        $um  = (int)$kar['uang_makan'];

        // Lembur bulan ini
        $lem = $conn->query("SELECT COALESCE(SUM(total_upah),0) as total FROM lembur WHERE kd_karyawan='$kd' AND MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun")->fetch_assoc();
        $total_lembur = (int)$lem['total'];

        $bruto = $gp + $utr + $um + $total_lembur;
        $biaya_jabatan = min(round($bruto * 0.05), 500000); // 5% max 500rb/bulan
        $netto_sebulan = $bruto - $biaya_jabatan;
        $netto_setahun = $netto_sebulan * 12;
        $total_ptkp    = (int)$kar['total_ptkp'];
        $pkp = max($netto_setahun - $total_ptkp, 0);

        // PPh21 progresif
        if ($pkp <= 50000000)       $pph21_setahun = round($pkp * 0.05);
        elseif ($pkp <= 250000000)  $pph21_setahun = 2500000 + round(($pkp-50000000) * 0.15);
        elseif ($pkp <= 500000000)  $pph21_setahun = 32500000 + round(($pkp-250000000) * 0.25);
        else                         $pph21_setahun = 95000000 + round(($pkp-500000000) * 0.30);

        $pph21_sebulan = round($pph21_setahun / 12);
        $tgl = "$tahun-$bulan-01";

        $stmt = $conn->prepare("INSERT INTO pph21 (kd_karyawan,periode_gaji,tanggal,gaji_pokok,tunj_transport,tunj_makan,total_lembur,total_bonus,bruto,biaya_jabatan,netto_sebulan,netto_setahun,total_ptkp,pkp,pph21_setahun,pph21_sebulan,kd_user) VALUES (?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssiiiiiiiiiiiis", $kd,$periode,$tgl,$gp,$utr,$um,$total_lembur,$bruto,$biaya_jabatan,$netto_sebulan,$netto_setahun,$total_ptkp,$pkp,$pph21_setahun,$pph21_sebulan,$kd_user);
        if ($stmt->execute()) $count++;
        $stmt->close();
    }
    $_SESSION['msg'] = "PPh21 berhasil dihitung untuk $count karyawan periode " . bulanIndonesia($bulan) . " $tahun";
    redirect("pph21.php?bulan=$bulan&tahun=$tahun");
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM pph21 WHERE no_pph21=$id");
    $_SESSION['msg'] = "Data PPh21 dihapus!";
    redirect("pph21.php?bulan=$bulan&tahun=$tahun");
}

$page_title = 'Manajemen PPh21';
require_once 'includes/header.php';
$result = $conn->query("SELECT p.*, k.nm_karyawan, j.nm_jabatan
    FROM pph21 p
    JOIN karyawan k ON p.kd_karyawan=k.kd_karyawan
    JOIN jabatan j ON k.kd_jabatan=j.kd_jabatan
    WHERE p.periode_gaji='$periode'
    ORDER BY k.nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Manajemen PPh 21</h4><h6>Perhitungan Pajak Penghasilan Pasal 21</h6></div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="POST" class="row g-2 align-items-end">
            <div class="col-auto"><label>Bulan</label>
                <select name="bulan" class="form-control">
                    <?php for($i=1;$i<=12;$i++): ?>
                    <option value="<?= str_pad($i,2,'0',STR_PAD_LEFT) ?>" <?= str_pad($i,2,'0',STR_PAD_LEFT)==$bulan?'selected':'' ?>><?= bulanIndonesia($i) ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto"><label>Tahun</label>
                <select name="tahun" class="form-control">
                    <?php for($y=2020;$y<=date('Y');$y++): ?>
                    <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto">
                <a href="pph21.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-info">Filter</a>
                <button type="submit" name="hitung" class="btn btn-submit">Hitung PPh21</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h6>Periode: <?= bulanIndonesia($bulan) ?> <?= $tahun ?></h6>
        <div class="table-responsive">
            <table class="table datatable">
                <thead><tr><th>Karyawan</th><th>Jabatan</th><th>Bruto</th><th>Biaya Jabatan</th><th>Netto/Bulan</th><th>PTKP</th><th>PKP</th><th>PPh21/Bulan</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php while ($row=$result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                    <td><?= $row['nm_jabatan'] ?></td>
                    <td><?= formatRupiah($row['bruto']) ?></td>
                    <td><?= formatRupiah($row['biaya_jabatan']) ?></td>
                    <td><?= formatRupiah($row['netto_sebulan']) ?></td>
                    <td><?= formatRupiah($row['total_ptkp']) ?></td>
                    <td><?= formatRupiah($row['pkp']) ?></td>
                    <td><strong class="text-danger"><?= formatRupiah($row['pph21_sebulan']) ?></strong></td>
                    <td><a href="pph21.php?delete=<?= $row['no_pph21'] ?>&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" onclick="return confirm('Hapus?')"><img src="assets/img/icons/delete.svg" alt="delete"></a></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
