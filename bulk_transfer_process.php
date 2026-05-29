<?php
/**
 * bulk_transfer_process.php
 * AJAX endpoint untuk inisiasi transfer & polling status via Midtrans Iris
 */
require_once 'config/database.php';
require_once 'config/MidtransIris.php';
require_login();

header('Content-Type: application/json');

if (!in_array((int)(current_user()['level'] ?? 99), [1, 3])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$raw    = file_get_contents('php://input');
$input  = json_decode($raw, true) ?? [];
$action = $input['action'] ?? '';
$bulan  = str_pad((int)($input['bulan'] ?? date('m')), 2, '0', STR_PAD_LEFT);
$tahun  = (int)($input['tahun'] ?? date('Y'));
$periode = "$tahun-$bulan";

$iris = new MidtransIris();

// ================================================================
// ACTION: initiate — kirim satu payout untuk satu no_penggajian
// ================================================================
if ($action === 'initiate') {
    $no_penggajian = (int)($input['no_penggajian'] ?? 0);
    if (!$no_penggajian) {
        echo json_encode(['success' => false, 'message' => 'ID penggajian tidak valid.']);
        exit;
    }

    // Ambil data penggajian + rekening karyawan
    $stmt = $conn->prepare("
        SELECT p.no_penggajian, p.gaji_bersih, p.status_bayar, p.midtrans_status,
               p.kd_karyawan, k.nm_karyawan, k.no_rekening, k.nama_bank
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

    // Buat/daftarkan beneficiary (boleh gagal jika sudah ada)
    $aliasName = 'kar_' . $row['kd_karyawan'];
    $iris->createBeneficiary([
        'alias_name' => $aliasName,
        'name'       => $row['nm_karyawan'],
        'account'    => $row['no_rekening'],
        'bank'       => MidtransIris::normalizeBankCode($row['nama_bank']),
        'email'      => strtolower(str_replace(' ', '.', $row['nm_karyawan'])) . '@perusahaan.co.id',
    ]);

    // Buat payout
    $notes   = 'Gaji ' . bulanIndonesia((int)$bulan) . ' ' . $tahun . ' - ' . $row['nm_karyawan'];
    $payout  = $iris->createPayouts([[
        'beneficiary_name'    => $row['nm_karyawan'],
        'beneficiary_account' => $row['no_rekening'],
        'beneficiary_bank'    => MidtransIris::normalizeBankCode($row['nama_bank']),
        'beneficiary_email'   => strtolower(str_replace(' ', '.', $row['nm_karyawan'])) . '@perusahaan.co.id',
        'amount'              => (string)$row['gaji_bersih'],
        'notes'               => $notes,
    ]]);

    // Ambil reference_no dari response
    $refNo  = $payout['payouts'][0]['reference_no'] ?? null;
    $status = 'queued';

    if (isset($payout['error']) && $payout['error']) {
        // Coba approve auto jika ada error dual-validation
        echo json_encode(['success' => false, 'message' => $payout['message'] ?? 'Gagal membuat payout.']);
        exit;
    }

    // Jika sandbox: langsung approve
    if (defined('MIDTRANS_ENV') && MIDTRANS_ENV === 'sandbox' && $refNo) {
        $iris->approvePayouts([$refNo]);
    }

    // Simpan ke DB
    $user   = current_user();
    $kd_user = $conn->real_escape_string($user['kd_user'] ?? '');
    $refNoE  = $conn->real_escape_string($refNo ?? '');

    $conn->query("
        UPDATE penggajian
        SET midtrans_ref_no   = '$refNoE',
            midtrans_status   = '$status',
            status_bayar      = 'Sudah',
            tanggal_bayar     = CURDATE(),
            waktu_transfer    = NOW()
        WHERE no_penggajian   = $no_penggajian
    ");

    echo json_encode([
        'success'         => true,
        'ref_no'          => $refNo,
        'midtrans_status' => $status,
        'message'         => 'Payout berhasil dibuat.',
    ]);
    exit;
}

// ================================================================
// ACTION: check_all — cek & update status semua payout periode ini
// ================================================================
if ($action === 'check_all') {
    $rows = [];
    $result = $conn->query("
        SELECT p.no_penggajian, p.midtrans_ref_no, p.midtrans_status
        FROM penggajian p
        WHERE p.periode_penggajian = '$periode'
          AND p.midtrans_ref_no IS NOT NULL
          AND p.midtrans_status != 'processed'
    ");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $details = $iris->getPayoutDetails($row['midtrans_ref_no']);
            $newStatus = $details['status'] ?? $row['midtrans_status'];

            // Update di DB
            $ns  = $conn->real_escape_string($newStatus);
            $id  = (int)$row['no_penggajian'];
            $waktu = ($newStatus === 'processed') ? ", waktu_transfer=NOW(), status_bayar='Sudah', tanggal_bayar=CURDATE()" : '';
            $conn->query("UPDATE penggajian SET midtrans_status='$ns' $waktu WHERE no_penggajian=$id");

            $row['midtrans_status'] = $newStatus;
            $rows[] = $row;
        }
    }

    echo json_encode(['success' => true, 'items' => $rows]);
    exit;
}

// ================================================================
// ACTION: check_one — cek status satu payout
// ================================================================
if ($action === 'check_one') {
    $no_penggajian = (int)($input['no_penggajian'] ?? 0);
    $stmt = $conn->prepare("SELECT midtrans_ref_no FROM penggajian WHERE no_penggajian=?");
    $stmt->bind_param('i', $no_penggajian);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !$row['midtrans_ref_no']) {
        echo json_encode(['success' => false, 'message' => 'Belum ada referensi Midtrans.']);
        exit;
    }

    $details = $iris->getPayoutDetails($row['midtrans_ref_no']);
    $newStatus = $details['status'] ?? 'unknown';

    $ns = $conn->real_escape_string($newStatus);
    $waktu = ($newStatus === 'processed') ? ", waktu_transfer=NOW(), status_bayar='Sudah', tanggal_bayar=CURDATE()" : '';
    $conn->query("UPDATE penggajian SET midtrans_status='$ns' $waktu WHERE no_penggajian=$no_penggajian");

    echo json_encode([
        'success'         => true,
        'midtrans_status' => $newStatus,
        'details'         => $details,
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action tidak dikenali.']);
