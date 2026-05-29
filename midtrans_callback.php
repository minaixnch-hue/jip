<?php
/**
 * midtrans_callback.php
 * Webhook receiver dari Midtrans Iris — update status_bayar otomatis
 *
 * Cara setup:
 * 1. Di dashboard Midtrans Iris → Settings → Webhook
 * 2. Masukkan URL: http://YOUR-DOMAIN/sistempenggajian_baru/midtrans_callback.php
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/MidtransIris.php';

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed');
}

// Baca raw body
$rawBody = file_get_contents('php://input');
if (!$rawBody) {
    http_response_code(400);
    die('Empty body');
}

// Validasi signature / callback token
$callbackToken = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';
$iris = new MidtransIris();

if (!$iris->validateCallback($rawBody, $callbackToken)) {
    http_response_code(401);
    // Log ke file untuk debugging (opsional)
    error_log('[Midtrans Callback] Invalid token. Body: ' . substr($rawBody, 0, 200));
    die('Unauthorized');
}

$data = json_decode($rawBody, true);
if (!$data) {
    http_response_code(400);
    die('Invalid JSON');
}

// Format payload Iris callback:
// { "reference_no": "...", "status": "processed|failed", "amount": "...", ... }
$referenceNo = $data['reference_no'] ?? '';
$status      = $data['status']       ?? '';

if (!$referenceNo || !$status) {
    http_response_code(400);
    die('Missing fields');
}

$refNoE  = $conn->real_escape_string($referenceNo);
$statusE = $conn->real_escape_string($status);

// Update status penggajian
if ($status === 'processed') {
    $conn->query("
        UPDATE penggajian
        SET midtrans_status = '$statusE',
            status_bayar    = 'Sudah',
            tanggal_bayar   = CURDATE(),
            waktu_transfer  = NOW()
        WHERE midtrans_ref_no = '$refNoE'
    ");
} elseif ($status === 'failed') {
    $conn->query("
        UPDATE penggajian
        SET midtrans_status = '$statusE',
            status_bayar    = 'Belum'
        WHERE midtrans_ref_no = '$refNoE'
    ");
} else {
    // queued, dll
    $conn->query("
        UPDATE penggajian
        SET midtrans_status = '$statusE'
        WHERE midtrans_ref_no = '$refNoE'
    ");
}

// Log ke tabel midtrans_batch jika ada batch_id
if (!empty($data['batch_id'])) {
    $batchId = (int)$data['batch_id'];
    // Cek apakah semua item di batch sudah selesai
    $pending = $conn->query("
        SELECT COUNT(*) as cnt FROM penggajian
        WHERE midtrans_batch_id = $batchId
          AND midtrans_status NOT IN ('processed','failed')
    ")->fetch_assoc();

    if ((int)$pending['cnt'] === 0) {
        $conn->query("UPDATE midtrans_batch SET status='done', updated_at=NOW() WHERE id=$batchId");
    }
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
