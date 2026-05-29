<?php
require_once 'config/database.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('penggajian_list.php'); }

$data = $conn->query("SELECT p.*, k.kd_karyawan, k.nm_karyawan, k.nik, k.no_telp,
    k.tempat_lahir, k.tgl_lahir, k.tgl_masuk, k.status_kawin, k.jumlah_anak,
    j.nm_jabatan, j.gaji_pokok, j.uang_transport, j.uang_makan,
    pt.kd_ptkp
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    LEFT JOIN ptkp pt ON k.id_ptkp = pt.id_ptkp
    WHERE p.no_penggajian=$id")->fetch_assoc();

if (!$data) { $_SESSION['err'] = "Data tidak ditemukan!"; redirect('penggajian_list.php'); }

$periode_parts = explode('-', $data['periode_penggajian']);
$bln = $periode_parts[1] ?? date('m');
$thn = $periode_parts[0] ?? date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Slip Gaji - <?= htmlspecialchars($data['nm_karyawan']) ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: Arial, sans-serif; font-size: 12px; color: #333; padding: 20px; }
.slip-container { max-width: 700px; margin: 0 auto; border: 2px solid #333; }
.slip-header { background: #1a3c5e; color: white; padding: 15px 20px; }
.slip-header h2 { font-size: 16px; margin-bottom: 4px; }
.slip-header p { font-size: 11px; opacity: 0.9; }
.slip-title { background: #f0f4f8; padding: 10px 20px; text-align: center; border-bottom: 1px solid #ccc; }
.slip-title h3 { font-size: 14px; color: #1a3c5e; }
.info-karyawan { padding: 12px 20px; border-bottom: 1px solid #ddd; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.info-item { display: flex; gap: 6px; }
.info-label { min-width: 110px; color: #666; }
.info-value { font-weight: bold; }
.gaji-section { padding: 12px 20px; }
.gaji-section h4 { font-size: 12px; color: #1a3c5e; border-bottom: 1px solid #1a3c5e; padding-bottom: 4px; margin-bottom: 8px; }
table.gaji-table { width: 100%; border-collapse: collapse; }
table.gaji-table td { padding: 4px 6px; border-bottom: 1px dotted #eee; }
table.gaji-table td:last-child { text-align: right; }
.gaji-row-total td { font-weight: bold; border-top: 2px solid #333; border-bottom: 2px solid #333; background: #f9f9f9; }
.slip-total { background: #1a3c5e; color: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
.slip-total .label { font-size: 13px; }
.slip-total .amount { font-size: 18px; font-weight: bold; }
.slip-footer { padding: 15px 20px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.ttd-box { text-align: center; }
.ttd-box .ttd-area { height: 60px; }
.ttd-box .ttd-name { border-top: 1px solid #333; padding-top: 4px; font-size: 11px; }
.status-badge { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 11px; }
.badge-lunas { background: #d4edda; color: #155724; }
.badge-belum { background: #fff3cd; color: #856404; }
@media print {
    .no-print { display: none; }
    body { padding: 0; }
}
</style>
</head>
<body>
<div class="no-print" style="margin-bottom:15px;">
    <button onclick="window.print()" style="padding:8px 20px;background:#1a3c5e;color:white;border:none;cursor:pointer;border-radius:4px;">🖨️ Cetak Slip Gaji</button>
    <a href="penggajian_list.php?bulan=<?= $bln ?>&tahun=<?= $thn ?>" style="margin-left:10px;padding:8px 20px;background:#6c757d;color:white;text-decoration:none;border-radius:4px;">← Kembali</a>
</div>

<div class="slip-container">
    <div class="slip-header">
        <h2>SISTEM INFORMASI PENGGAJIAN KARYAWAN</h2>
        <p>Slip Gaji Karyawan Periode <?= bulanIndonesia((int)$bln) ?> <?= $thn ?></p>
    </div>

    <div class="slip-title">
        <h3>SLIP GAJI</h3>
        <p>No. Penggajian: <strong><?= str_pad($data['no_penggajian'], 6, '0', STR_PAD_LEFT) ?></strong>
        &nbsp;|&nbsp;
        Status: <span class="status-badge <?= $data['status_bayar']=='Sudah'?'badge-lunas':'badge-belum' ?>"><?= $data['status_bayar']=='Sudah'?'✓ Sudah Dibayar':'⏳ Belum Dibayar' ?></span></p>
    </div>

    <div class="info-karyawan">
        <div class="info-grid">
            <div>
                <div class="info-item"><span class="info-label">Kode Karyawan</span><span>: <span class="info-value"><?= htmlspecialchars($data['kd_karyawan']) ?></span></span></div>
                <div class="info-item"><span class="info-label">NIK</span><span>: <span class="info-value"><?= htmlspecialchars($data['nik']) ?></span></span></div>
                <div class="info-item"><span class="info-label">Nama Karyawan</span><span>: <span class="info-value"><?= htmlspecialchars($data['nm_karyawan']) ?></span></span></div>
                <div class="info-item"><span class="info-label">Jabatan</span><span>: <?= htmlspecialchars($data['nm_jabatan']) ?></span></div>
            </div>
            <div>
                <div class="info-item"><span class="info-label">Status Kawin</span><span>: <?= $data['status_kawin'] ?></span></div>
                <div class="info-item"><span class="info-label">Jumlah Anak</span><span>: <?= $data['jumlah_anak'] ?></span></div>
                <div class="info-item"><span class="info-label">PTKP</span><span>: <?= $data['kd_ptkp'] ?? '-' ?></span></div>
                <div class="info-item"><span class="info-label">Tgl Masuk</span><span>: <?= formatDate($data['tgl_masuk']) ?></span></div>
            </div>
        </div>
    </div>

    <div class="gaji-section">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <!-- PENGHASILAN -->
            <div>
                <h4>PENGHASILAN</h4>
                <table class="gaji-table">
                    <tr><td>Gaji Pokok</td><td><?= formatRupiah($data['gaji_pokok']) ?></td></tr>
                    <tr><td>Uang Transport</td><td><?= formatRupiah($data['tunj_transport']) ?></td></tr>
                    <tr><td>Uang Makan</td><td><?= formatRupiah($data['tunj_makan']) ?></td></tr>
                    <tr><td>Total Lembur</td><td><?= formatRupiah($data['total_lembur']) ?></td></tr>
                    <tr><td>Bonus</td><td><?= formatRupiah($data['total_bonus']) ?></td></tr>
                    <tr class="gaji-row-total">
                        <td>Total Penghasilan</td>
                        <td><?= formatRupiah($data['gaji_pokok'] + $data['tunj_transport'] + $data['tunj_makan'] + $data['total_lembur'] + $data['total_bonus']) ?></td>
                    </tr>
                </table>
            </div>
            <!-- POTONGAN -->
            <div>
                <h4>POTONGAN</h4>
                <table class="gaji-table">
                    <tr><td>PPh Pasal 21</td><td><?= formatRupiah($data['pph21_sebulan']) ?></td></tr>
                    <tr><td>Cicilan Pinjaman</td><td><?= formatRupiah($data['total_pinjaman']) ?></td></tr>
                    <tr><td>&nbsp;</td><td>&nbsp;</td></tr>
                    <tr><td>&nbsp;</td><td>&nbsp;</td></tr>
                    <tr><td>&nbsp;</td><td>&nbsp;</td></tr>
                    <tr class="gaji-row-total">
                        <td>Total Potongan</td>
                        <td><?= formatRupiah($data['pph21_sebulan'] + $data['total_pinjaman']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="slip-total">
        <span class="label">GAJI BERSIH YANG DITERIMA</span>
        <span class="amount"><?= formatRupiah($data['gaji_bersih']) ?></span>
    </div>

    <div class="slip-footer">
        <div class="ttd-box">
            <p style="font-size:11px;margin-bottom:5px;">Dikeluarkan oleh,</p>
            <div class="ttd-area"></div>
            <div class="ttd-name">HRD / Accounting & Finance</div>
        </div>
        <div class="ttd-box">
            <p style="font-size:11px;margin-bottom:5px;">Diterima oleh,</p>
            <div class="ttd-area"></div>
            <div class="ttd-name"><?= htmlspecialchars($data['nm_karyawan']) ?></div>
        </div>
    </div>
</div>
</body>
</html>
