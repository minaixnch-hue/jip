<?php
/**
 * Export Lembur to Excel
 */
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['user_id'])) { redirect('login.php'); }
require_once __DIR__ . '/../includes/ExcelWriter.php';

$result = $conn->query("SELECT l.*, k.nik, k.nama 
    FROM lembur l 
    JOIN karyawan k ON l.karyawan_id=k.id 
    ORDER BY l.tanggal DESC");

$cols = 9;
$excel = new ExcelWriter();
$excel->writeTitle('DATA LEMBUR KARYAWAN', $cols);
$excel->writeSubtitle('PT ADJITAMA PERSADA', $cols);
$excel->writeSubtitle('Dicetak: ' . date('d-m-Y H:i:s'), $cols);
$excel->writeEmptyRow($cols);

$excel->writeHeader(['No', 'Tanggal', 'NIK', 'Nama', 'Jam Mulai', 'Jam Selesai', 'Jumlah Jam', 'Total (Rp)', 'Status']);

$no = 1;
$grandTotal = 0;
$totalJam = 0;
while ($row = $result->fetch_assoc()) {
    $excel->writeRow([
        $no++,
        date('d-m-Y', strtotime($row['tanggal'])),
        $row['nik'],
        $row['nama'],
        $row['jam_mulai'],
        $row['jam_selesai'],
        (float)$row['jumlah_jam'],
        (float)$row['total'],
        $row['status']
    ]);
    $grandTotal += $row['total'];
    $totalJam += $row['jumlah_jam'];
}

$excel->writeTotalRow(['', '', '', 'TOTAL', '', '', $totalJam, $grandTotal, '']);

$excel->download('Data_Lembur' . date('Ymd') . '.xls');
