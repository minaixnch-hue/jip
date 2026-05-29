<?php
ob_start();
// Database Configuration - Sistem Informasi Penggajian Karyawan
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'penggajian');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Helper functions
function sanitize($conn, $data) {
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}
function redirect($url) {
    header("Location: $url");
    exit();
}
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
function formatDate($date) {
    if (!$date) return '-';
    return date('d-m-Y', strtotime($date));
}
function bulanIndonesia($bulan) {
    $b = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $b[(int)$bulan] ?? $bulan;
}
// Status absensi: 0=Hadir, 1=Izin, 2=Sakit, 3=Alpha
function labelAbsensi($status) {
    $map = ['0'=>'Hadir','1'=>'Izin','2'=>'Sakit','3'=>'Alpha'];
    return $map[$status] ?? 'Hadir';
}
// Level: 1=Admin, 2=HRD, 3=Accounting&Finance, 4=Direktur, 5=Karyawan
function labelLevel($level) {
    $map = [1=>'Admin', 2=>'HRD', 3=>'Accounting & Finance', 4=>'Direktur', 5=>'Karyawan'];
    return $map[(int)$level] ?? 'Unknown';
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function current_user() {
    static $cached = null;
    if ($cached !== null) return $cached;
    if (!isset($_SESSION['user_id'])) return null;
    global $conn;
    $uid = $conn->real_escape_string($_SESSION['user_id']);
    $cached = $conn->query("SELECT * FROM users WHERE kd_user='$uid'")->fetch_assoc();
    return $cached;
}

function require_login() {
    if (!isset($_SESSION['user_id'])) redirect('login.php');
}

function require_level($levels) {
    require_login();
    if (!is_array($levels)) $levels = [$levels];
    $user = current_user();
    if (!in_array((int)($user['level'] ?? 99), $levels, true)) redirect('index.php');
}
