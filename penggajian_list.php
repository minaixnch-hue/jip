<?php
require_once 'config/database.php';
require_login();

$bulan = str_pad((int)($_GET['bulan'] ?? date('m')), 2, '0', STR_PAD_LEFT);
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$redirect_filter = "penggajian_list.php?bulan=$bulan&tahun=$tahun";

// Manual bayar gaji (tanpa Xendit)
if (isset($_GET['bayar'])) {
    $level = (int)(current_user()['level'] ?? 99);
    if (!in_array($level, [1, 3], true)) {
        $_SESSION['err'] = 'Akses ditolak.';
        redirect($redirect_filter);
    }

    $id = (int)$_GET['bayar'];
    if (!$id) {
        $_SESSION['err'] = 'ID penggajian tidak valid.';
        redirect($redirect_filter);
    }

    $stmt = $conn->prepare("SELECT * FROM penggajian WHERE no_penggajian=? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $_SESSION['err'] = 'Data penggajian tidak ditemukan.';
        redirect($redirect_filter);
    }

    if (($row['status_bayar'] ?? '') === 'Sudah') {
        $_SESSION['msg'] = 'Gaji sudah dibayar.';
        redirect($redirect_filter);
    }

    // Cegah double-payment jika sudah ada jejak transaksi Xendit
    $hasXenditTrace = !empty($row['xendit_disbursement_id'] ?? null) || !empty($row['xendit_status'] ?? null);
    if ($hasXenditTrace) {
        $_SESSION['err'] = 'Tidak bisa bayar manual karena sudah ada transaksi Xendit.';
        redirect($redirect_filter);
    }

    $stmt = $conn->prepare("UPDATE penggajian SET status_bayar='Sudah', tanggal_bayar=CURDATE() WHERE no_penggajian=? AND status_bayar='Belum'");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    $_SESSION['msg'] = $affected > 0 ? 'Gaji berhasil ditandai sudah dibayar.' : 'Gaji sudah dibayar.';
    redirect($redirect_filter);
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Kembalikan status pinjaman yang terhubung dengan penggajian ini menjadi Hutang
    $conn->query("UPDATE peminjaman SET status_lunas='Hutang', no_penggajian=NULL WHERE no_penggajian=$id");
    
    $conn->query("DELETE FROM penggajian WHERE no_penggajian=$id");
    $_SESSION['msg'] = "Data penggajian dihapus! Pinjaman yang terkait telah dikembalikan statusnya menjadi Hutang.";
    redirect('penggajian_list.php');
}

$page_title = 'Data Penggajian';
require_once 'includes/header.php';

$periode = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT);

$result = $conn->query("SELECT p.*, k.kd_karyawan, k.nm_karyawan, j.nm_jabatan
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    WHERE p.periode_penggajian='$periode'
    ORDER BY k.nm_karyawan");
?>
<div class="page-header">
    <div class="page-title"><h4>Laporan Penggajian</h4><h6>Rekap data gaji karyawan</h6></div>
    <div class="page-btn d-flex gap-2">
        <a href="penggajian_proses.php" class="btn btn-added">Proses Penggajian</a>
        <a href="bulk_transfer.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-submit">
            <i class="fas fa-paper-plane me-1"></i> Bayar Massal via Xendit
        </a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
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
            <div class="col-auto"><button type="submit" class="btn btn-submit">Filter</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h6>Periode: <?= bulanIndonesia((int)$bulan) ?> <?= $tahun ?></h6>
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>No Penggajian</th><th>Kode</th><th>Nama Karyawan</th><th>Jabatan</th>
                        <th>Gaji Pokok</th><th>Tunjangan</th><th>Lembur</th>
                        <th>Potongan</th><th>Gaji Bersih</th><th>Status</th>
                        <th>Status Xendit</th><th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $canManualPay = in_array((int)(current_user()['level'] ?? 99), [1, 3], true);
                $grand = 0;
                if ($result) while ($row = $result->fetch_assoc()):
                    $grand += $row['gaji_bersih'];
                    $tunjangan = $row['tunj_transport'] + $row['tunj_makan'];
                    $potongan  = $row['total_pinjaman'] + $row['pph21_sebulan'];
                    $hasXenditTrace = !empty($row['xendit_disbursement_id'] ?? null) || !empty($row['xendit_status'] ?? null);
                ?>
                    <tr>
                        <td><?= $row['no_penggajian'] ?></td>
                        <td><?= htmlspecialchars($row['kd_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= $row['nm_jabatan'] ?? '-' ?></td>
                        <td><?= formatRupiah($row['gaji_pokok']) ?></td>
                        <td><?= formatRupiah($tunjangan) ?></td>
                        <td><?= formatRupiah($row['total_lembur']) ?></td>
                        <td class="text-danger"><?= formatRupiah($potongan) ?></td>
                        <td><strong><?= formatRupiah($row['gaji_bersih']) ?></strong></td>
                        <td><span class="badges <?= $row['status_bayar']=='Sudah'?'bg-lightgreen':'bg-lightyellow' ?>"><?= $row['status_bayar'] ?></span></td>
                        <td>
                            <?php
                            $xs = $row['xendit_status'] ?? null;
                            if ($xs === 'processed')       echo '<span style="background:#d1e7dd;color:#0f5132;padding:3px 8px;border-radius:10px;font-size:11px;font-weight:600;"><i class="fas fa-check me-1"></i>Berhasil</span>';
                            elseif ($xs === 'queued')     echo '<span style="background:#fff3cd;color:#856404;padding:3px 8px;border-radius:10px;font-size:11px;font-weight:600;"><i class="fas fa-clock me-1"></i>Diproses</span>';
                            elseif ($xs === 'failed')     echo '<span style="background:#f8d7da;color:#842029;padding:3px 8px;border-radius:10px;font-size:11px;font-weight:600;"><i class="fas fa-times me-1"></i>Gagal</span>';
                            else                           echo '<span style="color:#aaa;font-size:12px;">—</span>';
                            ?>
                        </td>
                        <td>
                            <a href="slip_gaji.php?id=<?= $row['no_penggajian'] ?>" class="btn btn-sm btn-info" title="Slip Gaji"><i class="fas fa-print"></i></a>
                            <?php if ($canManualPay && $row['status_bayar'] === 'Belum' && !$hasXenditTrace): ?>
                                <a class="btn btn-sm btn-success ms-1"
                                   href="penggajian_list.php?bayar=<?= $row['no_penggajian'] ?>&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>"
                                   onclick="return confirm('Tandai gaji ini sudah dibayar?')"
                                   title="Bayar (Manual)">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <a class="ms-1" href="penggajian_list.php?delete=<?= $row['no_penggajian'] ?>&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" onclick="return confirm('Hapus data penggajian ini?')"><img src="assets/img/icons/delete.svg" alt="delete"></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="8" class="text-end fw-bold">Total:</td>
                        <td colspan="4"><strong><?= formatRupiah($grand) ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
