<?php
/**
 * bulk_transfer_process.php
 * ------------------------------------------------------------
 * AJAX endpoint untuk inisiasi transfer gaji & polling status
 * melalui Xendit Disbursement API.
 *
 * Action yang didukung:
 *   - initiate  : buat disbursement untuk satu no_penggajian
 *   - check_all : sinkronkan status semua disbursement periode ini
 *   - check_one : sinkronkan status satu disbursement
 */

require_once 'config/database.php';
require_once 'config/XenditDisbursement.php';
require_login();

header('Content-Type: application/json');

// Hanya Admin (1) dan Accounting (3) yang boleh akses
if (!in_array((int)(current_user()['level'] ?? 99), [1, 3], true)) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$raw     = file_get_contents('php://input');
$input   = json_decode($raw, true) ?? [];
$action  = $input['action'] ?? '';
$bulan   = str_pad((int)($input['bulan'] ?? date('m')), 2, '0', STR_PAD_LEFT);
$tahun   = (int)($input['tahun'] ?? date('Y'));
$periode = "$tahun-$bulan";

$xendit = new XenditDisbursement();

/**
 * Helper: update status disbursement pada tabel penggajian.
 */
function applyDisbursementStatus(mysqli $conn, int $noPenggajian, string $internalStatus): void
{
    $statusE = $conn->real_escape_string($internalStatus);
    if ($internalStatus === 'processed') {
        $conn->query("
            UPDATE penggajian
            SET xendit_status = '$statusE',
                status_bayar  = 'Sudah',
                tanggal_bayar = CURDATE(),
                waktu_transfer = NOW()
            WHERE no_penggajian = $noPenggajian
        ");
    } elseif ($internalStatus === 'failed') {
        $conn->query("
            UPDATE penggajian
            SET xendit_status = '$statusE',
                status_bayar  = 'Belum'
            WHERE no_penggajian = $noPenggajian
        ");
    } else { // queued / lainnya
        $conn->query("
            UPDATE penggajian
            SET xendit_status = '$statusE'
            WHERE no_penggajian = $noPenggajian
        ");
    }
}

// ================================================================
// ACTION: initiate — buat satu disbursement untuk satu no_penggajian
// ================================================================
if ($action === 'initiate') {
    $no_penggajian = (int)($input['no_penggajian'] ?? 0);
    if (!$no_penggajian) {
        echo json_encode(['success' => false, 'message' => 'ID penggajian tidak valid.']);
        exit;
    }

    // Ambil data penggajian + rekening karyawan
    $stmt = $conn->prepare("
        SELECT p.no_penggajian, p.gaji_bersih, p.status_bayar, p.xendit_status,
               p.xendit_external_id, p.kd_karyawan,
               k.nm_karyawan, k.no_rekening, k.nama_bank
        FROM penggajian p
        JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
        WHERE p.no_penggajian = ?
    ");
    $stmt->bind_param('i', $no_penggajian);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Data penggajian tidak ditemukan.']);
        exit;
    }
    if ($row['status_bayar'] === 'Sudah') {
        echo json_encode(['success' => false, 'message' => 'Gaji sudah dibayar.']);
        exit;
    }
    if (!$row['no_rekening'] || !$row['nama_bank']) {
        echo json_encode(['success' => false, 'message' => 'Data rekening bank karyawan belum diisi.']);
        exit;
    }
    if ((int)$row['gaji_bersih'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Nominal gaji tidak valid.']);
        exit;
    }

    // external_id unik & deterministik (juga dipakai sebagai idempotency key)
    $externalId = 'GAJI-' . $periode . '-' . $row['kd_karyawan'] . '-' . $no_penggajian;
    $description = 'Gaji ' . bulanIndonesia((int)$bulan) . ' ' . $tahun . ' - ' . $row['nm_karyawan'];

    $resp = $xendit->createDisbursement([
        'external_id'         => $externalId,
        'bank_code'           => XenditDisbursement::normalizeBankCode($row['nama_bank']),
        'account_holder_name' => $row['nm_karyawan'],
        'account_number'      => preg_replace('/\s+/', '', $row['no_rekening']),
        'description'         => $description,
        'amount'             => (int)$row['gaji_bersih'],
    ], $externalId);

    if (!empty($resp['error'])) {
        echo json_encode([
            'success' => false,
            'message' => $resp['message'] ?? 'Gagal membuat disbursement Xendit.',
        ]);
        exit;
    }

    $disbursementId = $resp['id'] ?? null;
    $internalStatus = XenditDisbursement::mapStatus($resp['status'] ?? 'PENDING');

    // Simpan ke DB
    $extE = $conn->real_escape_string($externalId);
    $idE  = $conn->real_escape_string($disbursementId ?? '');
    $stE  = $conn->real_escape_string($internalStatus);

    if ($internalStatus === 'processed') {
        $conn->query("
            UPDATE penggajian
            SET xendit_external_id     = '$extE',
                xendit_disbursement_id = '$idE',
                xendit_status          = '$stE',
                status_bayar           = 'Sudah',
                tanggal_bayar          = CURDATE(),
                waktu_transfer         = NOW()
            WHERE no_penggajian        = $no_penggajian
        ");
    } else {
        // PENDING/queued: tandai sudah diproses agar tidak dobel-kirim,
        // status final diperbarui via webhook / Refresh Status.
        $conn->query("
            UPDATE penggajian
            SET xendit_external_id     = '$extE',
                xendit_disbursement_id = '$idE',
                xendit_status          = '$stE',
                status_bayar           = 'Sudah',
                tanggal_bayar          = CURDATE(),
                waktu_transfer         = NOW()
            WHERE no_penggajian        = $no_penggajian
        ");
    }

    echo json_encode([
        'success'       => true,
        'disbursement_id' => $disbursementId,
        'external_id'   => $externalId,
        'xendit_status' => $internalStatus,
        'message'       => 'Disbursement berhasil dibuat.',
    ]);
    exit;
}

// ================================================================
// ACTION: check_all — sinkronkan status semua disbursement periode ini
// ================================================================
if ($action === 'check_all') {
    $rows   = [];
    $result = $conn->query("
        SELECT no_penggajian, xendit_disbursement_id, xendit_status
        FROM penggajian
        WHERE periode_penggajian = '$periode'
          AND xendit_disbursement_id IS NOT NULL
          AND xendit_disbursement_id <> ''
          AND xendit_status <> 'processed'
    ");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $details   = $xendit->getDisbursement($row['xendit_disbursement_id']);
            $newStatus = empty($details['error'])
                ? XenditDisbursement::mapStatus($details['status'] ?? 'PENDING')
                : $row['xendit_status'];

            applyDisbursementStatus($conn, (int)$row['no_penggajian'], $newStatus);
            $rows[] = [
                'no_penggajian' => $row['no_penggajian'],
                'xendit_status' => $newStatus,
            ];
        }
    }

    echo json_encode(['success' => true, 'items' => $rows]);
    exit;
}

// ================================================================
// ACTION: check_one — sinkronkan status satu disbursement
// ================================================================
if ($action === 'check_one') {
    $no_penggajian = (int)($input['no_penggajian'] ?? 0);
    $stmt = $conn->prepare("SELECT xendit_disbursement_id FROM penggajian WHERE no_penggajian = ?");
    $stmt->bind_param('i', $no_penggajian);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || empty($row['xendit_disbursement_id'])) {
        echo json_encode(['success' => false, 'message' => 'Belum ada referensi disbursement Xendit.']);
        exit;
    }

    $details   = $xendit->getDisbursement($row['xendit_disbursement_id']);
    $newStatus = empty($details['error'])
        ? XenditDisbursement::mapStatus($details['status'] ?? 'PENDING')
        : 'queued';

    applyDisbursementStatus($conn, $no_penggajian, $newStatus);

    echo json_encode([
        'success'       => true,
        'xendit_status' => $newStatus,
        'details'       => $details,
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action tidak dikenali.']);
