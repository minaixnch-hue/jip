<?php
/**
 * Export Rekap Absensi to Excel
 */
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id'])) { redirect('login.php'); }
require_once __DIR__ . '/../includes/ExcelWriter.php';

$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$nama_bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$result = $conn->query("SELECT k.nik, k.nama, j.nama_jabatan,
    SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN a.status='Alpha' THEN 1 ELSE 0 END) as alpha,
    SUM(CASE WHEN a.status='Cuti' THEN 1 ELSE 0 END) as cuti,
    COUNT(a.id) as total_hari,
    COALESCE(SUM(TIMESTAMPDIFF(HOUR, a.jam_masuk, a.jam_keluar)),0) as total_jam
    FROM karyawan k 
    LEFT JOIN jabatan j ON k.jabatan_id=j.id
    LEFT JOIN absensi a ON k.id=a.karyawan_id AND MONTH(a.tanggal)=$bulan AND YEAR(a.tanggal)=$tahun
    WHERE k.status='Aktif'
    GROUP BY k.id ORDER BY k.nama");

$cols = 11;
$excel = new ExcelWriter();
$excel->writeTitle('REKAP ABSENSI KARYAWAN', $cols);
$excel->writeSubtitle('PT ADJITAMA PERSADA', $cols);
$excel->writeSubtitle('Periode: ' . $nama_bulan[$bulan] . ' ' . $tahun, $cols);
$excel->writeEmptyRow($cols);

$excel->writeHeader(['No', 'NIK', 'Nama', 'Jabatan', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Cuti', 'Total Hari', 'Total Jam']);

$no = 1;
$totals = ['hadir'=>0, 'izin'=>0, 'sakit'=>0, 'alpha'=>0, 'cuti'=>0, 'total_hari'=>0, 'total_jam'=>0];
while ($row = $result->fetch_assoc()) {
    $excel->writeRow([
        $no++,
        $row['nik'],
        $row['nama'],
        $row['nama_jabatan'] ?? '-',
        (int)$row['hadir'],
        (int)$row['izin'],
        (int)$row['sakit'],
        (int)$row['alpha'],
        (int)$row['cuti'],
        (int)$row['total_hari'],
        (float)$row['total_jam']
    ]);
    $totals['hadir'] += $row['hadir'];
    $totals['izin'] += $row['izin'];
    $totals['sakit'] += $row['sakit'];
    $totals['alpha'] += $row['alpha'];
    $totals['cuti'] += $row['cuti'];
    $totals['total_hari'] += $row['total_hari'];
    $totals['total_jam'] += $row['total_jam'];
}

$excel->writeRow(['TOTAL', '', '', '', $totals['hadir'], $totals['izin'], $totals['sakit'], $totals['alpha'], $totals['cuti'], $totals['total_hari'], $totals['total_jam']], 'total');
$currentRow = count($excel->getSheetRows()) - 1;
$excel->addMerge($currentRow, 0, $currentRow, 3);

$excel->download('Rekap_Absensi_' . $nama_bulan[$bulan] . '_' . $tahun . '.xls');
