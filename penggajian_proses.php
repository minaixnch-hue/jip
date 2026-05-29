<?php
require_once 'config/database.php';
require_login();

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT);

if (isset($_POST['proses'])) {
    $bulan = str_pad((int)$_POST['bulan'], 2, '0', STR_PAD_LEFT);
    $tahun = (int)$_POST['tahun'];
    $periode = "$tahun-$bulan";
    $user = current_user();
    $kd_user = $user['kd_user'] ?? '';
    $tgl = "$tahun-$bulan-01";

    $karyawan_list = $conn->query("SELECT k.*, j.gaji_pokok, j.uang_transport, j.uang_makan
        FROM karyawan k
        JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan");

    if (!$karyawan_list) {
        $_SESSION['err'] = "Query gagal: " . $conn->error;
        redirect("penggajian_proses.php?bulan=$bulan&tahun=$tahun");
    }

    $count = 0;
    while ($kar = $karyawan_list->fetch_assoc()) {
        $kd = $kar['kd_karyawan'];

        // Cek sudah diproses
        $cek = $conn->query("SELECT no_penggajian FROM penggajian WHERE kd_karyawan='$kd' AND periode_penggajian='$periode'");
        if ($cek && $cek->num_rows > 0) continue;

        $gp  = (int)$kar['gaji_pokok'];
        $utr = (int)$kar['uang_transport'];
        $um  = (int)$kar['uang_makan'];

        // Total lembur bulan ini
        $lem = $conn->query("SELECT COALESCE(SUM(total_upah),0) as total FROM lembur
            WHERE kd_karyawan='$kd' AND MONTH(tanggal)=$bulan AND YEAR(tanggal)=$tahun")->fetch_assoc();
        $total_lembur = (int)$lem['total'];

        // Total pinjaman yang masih hutang dan sudah disetujui
        $pjm = $conn->query("SELECT COALESCE(SUM(besar_pinjaman),0) as total FROM peminjaman
            WHERE kd_karyawan='$kd' AND status_lunas='Hutang' AND status='Disetujui'")->fetch_assoc();
        $total_pinjaman = (int)$pjm['total'];

        // PPh21 bulan ini (dari tabel pph21 jika sudah dihitung)
        $pph = $conn->query("SELECT pph21_sebulan FROM pph21
            WHERE kd_karyawan='$kd' AND periode_gaji='$periode'")->fetch_assoc();
        $pph21_sebulan = $pph ? (int)$pph['pph21_sebulan'] : 0;

        // Hitung gaji bersih
        $gaji_bersih = $gp + $utr + $um + $total_lembur - $total_pinjaman - $pph21_sebulan;
        if ($gaji_bersih < 0) $gaji_bersih = 0;

        $stmt = $conn->prepare("INSERT INTO penggajian (kd_karyawan,periode_penggajian,tanggal,gaji_pokok,tunj_transport,tunj_makan,total_lembur,total_bonus,total_pinjaman,pph21_sebulan,gaji_bersih,kd_user) VALUES (?,?,?,?,?,?,?,0,?,?,?,?)");
        $stmt->bind_param("sssiiiiiiis", $kd,$periode,$tgl,$gp,$utr,$um,$total_lembur,$total_pinjaman,$pph21_sebulan,$gaji_bersih,$kd_user);
        if ($stmt->execute()) {
            $last_id = $conn->insert_id;
            $count++;
            // Jika ada pinjaman yang dipotong, tandai sebagai Lunas dan hubungkan ke ID penggajian ini
            if ($total_pinjaman > 0) {
                $conn->query("UPDATE peminjaman SET status_lunas='Lunas', no_penggajian=$last_id WHERE kd_karyawan='$kd' AND status_lunas='Hutang' AND status='Disetujui'");
            }
        }
        $stmt->close();
    }

    if ($count > 0) {
        $_SESSION['msg'] = "Penggajian berhasil diproses untuk $count karyawan periode " . bulanIndonesia((int)$bulan) . " $tahun!";
    } else {
        $_SESSION['err'] = "Tidak ada karyawan baru untuk diproses atau sudah diproses sebelumnya.";
    }
    redirect("penggajian_proses.php?bulan=$bulan&tahun=$tahun");
}

$page_title = 'Proses Penggajian';
require_once 'includes/header.php';

$gaji_list = $conn->query("SELECT p.*, k.kd_karyawan, k.nm_karyawan, j.nm_jabatan
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    WHERE p.periode_penggajian='$periode'
    ORDER BY k.nm_karyawan");
?>

<div class="page-header">
    <div class="page-title"><h4>Proses Penggajian</h4><h6>Perhitungan gaji karyawan per periode</h6></div>
    <div class="page-btn">
        <a href="bulk_transfer.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-submit">
            <i class="fas fa-paper-plane me-1"></i> Transfer Gaji via Midtrans
        </a>
    </div>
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
                <a href="penggajian_proses.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-info">Filter</a>
                <button type="submit" name="proses" value="1" class="btn btn-submit"><i class="fas fa-cog me-1"></i> Proses Gaji</button>
            </div>
        </form>
        <div class="alert alert-info mt-3 mb-0">
            <small><i class="fas fa-info-circle"></i> Pastikan data <strong>PPh21</strong> sudah dihitung terlebih dahulu sebelum memproses penggajian.</small>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h6>Hasil Penggajian - <?= bulanIndonesia((int)$bulan) ?> <?= $tahun ?></h6>
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>Kode</th><th>Nama</th><th>Jabatan</th>
                        <th>Gaji Pokok</th><th>Transport</th><th>Makan</th>
                        <th>Lembur</th><th>Pinjaman</th><th>PPh21</th>
                        <th>Gaji Bersih</th><th>Status</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $grand_total = 0;
                if ($gaji_list) while ($row = $gaji_list->fetch_assoc()):
                    $grand_total += $row['gaji_bersih'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($row['kd_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= formatRupiah($row['gaji_pokok']) ?></td>
                        <td><?= formatRupiah($row['tunj_transport']) ?></td>
                        <td><?= formatRupiah($row['tunj_makan']) ?></td>
                        <td class="text-success"><?= formatRupiah($row['total_lembur']) ?></td>
                        <td class="text-danger"><?= formatRupiah($row['total_pinjaman']) ?></td>
                        <td class="text-danger"><?= formatRupiah($row['pph21_sebulan']) ?></td>
                        <td><strong><?= formatRupiah($row['gaji_bersih']) ?></strong></td>
                        <td><span class="badges <?= $row['status_bayar']=='Sudah'?'bg-lightgreen':'bg-lightyellow' ?>"><?= $row['status_bayar'] ?></span></td>
                        <td>
                            <a href="slip_gaji.php?id=<?= $row['no_penggajian'] ?>" class="btn btn-sm btn-info" title="Cetak Slip"><i class="fas fa-print"></i></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="9" class="text-end fw-bold">Total Pengeluaran Gaji:</td>
                        <td colspan="3"><strong><?= formatRupiah($grand_total) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
