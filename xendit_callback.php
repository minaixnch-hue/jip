<?php
/**
 * xendit_callback.php
 * ------------------------------------------------------------
 * Webhook receiver dari Xendit — memperbarui status_bayar otomatis
 * ketika disbursement berhasil (COMPLETED) atau gagal (FAILED).
 *
 * Cara setup:
 *   1. Dashboard Xendit  -> Settings -> Webhooks
 *   2. Disbursement URL  : https://YOUR-DOMAIN/sistempenggajian_baru/xendit_callback.php
 *   3. Salin "Webhook Verification Token" ke config/xendit.php
 *      (atau environment variable XENDIT_WEBHOOK_TOKEN).
 *
 * Payload Xendit (disbursement):
 * {
 *   "id": "57f6fbf26c5c3a5b60c3e...",
 *   "external_id": "GAJI-2026-03-K001-12",
 *   "amount": 5000000,
 *   "status": "COMPLETED" | "FAILED",
 *   "bank_code": "BCA",
 *   "account_holder_name": "Budi Santoso",
 *   ...
 * }
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/XenditDisbursement.php';

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed');
}

// Validasi token webhook (header: x-callback-token)
$callbackToken = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';
$xendit = new XenditDisbursement();

if (!$xendit->validateCallback($callbackToken)) {
    http_response_code(401);
    error_log('[Xendit Callback] Invalid token.');
    die('Unauthorized');
}

// Baca & decode body
$rawBody = file_get_contents('php://input');
$data    = json_decode($rawBody, true);
if (!$data) {
    http_response_code(400);
    die('Invalid JSON');
}

$disbursementId = $data['id']          ?? '';
$externalId     = $data['external_id'] ?? '';
$xenditStatus   = $data['status']      ?? '';

if (!$xenditStatus || (!$disbursementId && !$externalId)) {
    http_response_code(400);
    die('Missing fields');
}

$internalStatus = XenditDisbursement::mapStatus($xenditStatus);

// Tentukan kondisi pencocokan: utamakan disbursement id, fallback ke external_id
if ($disbursementId !== '') {
    $where = "xendit_disbursement_id = '" . $conn->real_escape_string($disbursementId) . "'";
} else {
    $where = "xendit_external_id = '" . $conn->real_escape_string($externalId) . "'";
}

$statusE = $conn->real_escape_string($internalStatus);

if ($internalStatus === 'processed') {
    $conn->query("
        UPDATE penggajian
        SET xendit_status  = '$statusE',
            status_bayar   = 'Sudah',
            tanggal_bayar  = CURDATE(),
            waktu_transfer = NOW()
        WHERE $where
    ");
} elseif ($internalStatus === 'failed') {
    $conn->query("
        UPDATE penggajian
        SET xendit_status = '$statusE',
            status_bayar  = 'Belum'
        WHERE $where
    ");
} else {
    $conn->query("
        UPDATE penggajian
        SET xendit_status = '$statusE'
        WHERE $where
    ");
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
