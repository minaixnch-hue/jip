<?php
/**
 * XenditDisbursement
 * ------------------------------------------------------------
 * PHP wrapper untuk Xendit Disbursement API (transfer/payout gaji).
 *
 * Dokumentasi:
 *   - https://docs.xendit.co/docs/integration-payouts
 *   - https://developers.xendit.co/api-reference/#create-disbursement
 *
 * Endpoint utama:
 *   POST /disbursements            -> buat disbursement (single)
 *   GET  /disbursements/{id}       -> detail by Xendit ID
 *   GET  /disbursements?external_id=...  -> cari by external_id
 *   GET  /available_disbursements_banks  -> daftar bank yang didukung
 *   GET  /balance                  -> cek saldo akun
 */
class XenditDisbursement
{
    private string $secretKey;
    private string $baseUrl;

    public function __construct()
    {
        require_once __DIR__ . '/xendit.php';
        $this->secretKey = XENDIT_SECRET_KEY;
        $this->baseUrl   = rtrim(XENDIT_BASE_URL, '/');
    }

    // ----------------------------------------------------------------
    // HTTP Request helper (Basic Auth: secretKey sebagai username)
    // ----------------------------------------------------------------
    private function request(string $method, string $endpoint, array $data = [], array $extraHeaders = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($endpoint, '/');
        $ch  = curl_init($url);

        $headers = array_merge([
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->secretKey . ':'),
        ], $extraHeaders);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));

        if (!empty($data) && in_array(strtoupper($method), ['POST', 'PATCH', 'PUT'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return ['error' => true, 'message' => 'cURL error: ' . $error];
        }

        $decoded = json_decode($response, true);
        if ($decoded === null) {
            return ['error' => true, 'message' => 'Invalid JSON response', 'raw' => $response, 'http_code' => $httpCode];
        }

        // Xendit mengembalikan field "error_code" + "message" saat gagal.
        if ($httpCode >= 400 || isset($decoded['error_code'])) {
            $decoded['error'] = true;
            $decoded['message'] = $decoded['message'] ?? ($decoded['error_code'] ?? 'Permintaan ke Xendit gagal.');
        }

        $decoded['http_code'] = $httpCode;
        return $decoded;
    }

    // ----------------------------------------------------------------
    // Cek saldo (balance) akun Xendit
    // ----------------------------------------------------------------
    public function getBalance(): array
    {
        return $this->request('GET', 'balance');
    }

    // ----------------------------------------------------------------
    // Daftar bank yang didukung untuk disbursement
    // ----------------------------------------------------------------
    public function getAvailableBanks(): array
    {
        return $this->request('GET', 'available_disbursements_banks');
    }

    // ----------------------------------------------------------------
    // Buat disbursement (transfer ke satu rekening)
    // ----------------------------------------------------------------
    /**
     * @param array $params [
     *     'external_id'        => 'GAJI-2026-03-K001',   // unik per transaksi
     *     'bank_code'          => 'BCA',
     *     'account_holder_name'=> 'Budi Santoso',
     *     'account_number'     => '1234567890',
     *     'description'        => 'Gaji Maret 2026',
     *     'amount'             => 5000000,               // integer untuk IDR
     * ]
     * @param string $idempotencyKey  kunci idempotensi (mencegah double-transfer)
     */
    public function createDisbursement(array $params, string $idempotencyKey = ''): array
    {
        $extra = [];
        if ($idempotencyKey !== '') {
            $extra[] = 'X-IDEMPOTENCY-KEY: ' . $idempotencyKey;
        }
        return $this->request('POST', 'disbursements', $params, $extra);
    }

    // ----------------------------------------------------------------
    // Detail disbursement berdasarkan Xendit ID
    // ----------------------------------------------------------------
    public function getDisbursement(string $disbursementId): array
    {
        return $this->request('GET', 'disbursements/' . rawurlencode($disbursementId));
    }

    // ----------------------------------------------------------------
    // Cari disbursement berdasarkan external_id (mengembalikan array)
    // ----------------------------------------------------------------
    public function getDisbursementByExternalId(string $externalId): array
    {
        return $this->request('GET', 'disbursements?external_id=' . rawurlencode($externalId));
    }

    // ----------------------------------------------------------------
    // Validasi webhook callback dari Xendit.
    // Xendit mengirim header "x-callback-token" yang harus sama persis
    // dengan Webhook Verification Token di dashboard.
    // ----------------------------------------------------------------
    public function validateCallback(string $callbackToken): bool
    {
        if (!defined('XENDIT_WEBHOOK_TOKEN') || XENDIT_WEBHOOK_TOKEN === '') {
            return false;
        }
        return hash_equals(XENDIT_WEBHOOK_TOKEN, $callbackToken);
    }

    // ----------------------------------------------------------------
    // Normalisasi nama bank -> kode bank Xendit.
    // Referensi: https://docs.xendit.co/docs/bank-channels
    // ----------------------------------------------------------------
    public static function normalizeBankCode(string $bank): string
    {
        $map = [
            'BCA'     => 'BCA',
            'BNI'     => 'BNI',
            'BRI'     => 'BRI',
            'MANDIRI' => 'MANDIRI',
            'CIMB'    => 'CIMB_NIAGA',
            'DANAMON' => 'DANAMON',
            'PERMATA' => 'PERMATA',
            'BSI'     => 'BSI',
            'BTN'     => 'BTN',
            'OCBC'    => 'OCBC',
            'MEGA'    => 'MEGA',
        ];
        $upper = strtoupper(trim($bank));
        return $map[$upper] ?? $upper;
    }

    // ----------------------------------------------------------------
    // Pemetaan status Xendit -> status internal aplikasi.
    //   Xendit  : PENDING | COMPLETED | FAILED
    //   Internal: queued  | processed | failed
    // ----------------------------------------------------------------
    public static function mapStatus(string $xenditStatus): string
    {
        $map = [
            'PENDING'   => 'queued',
            'COMPLETED' => 'processed',
            'FAILED'    => 'failed',
        ];
        return $map[strtoupper($xenditStatus)] ?? 'queued';
    }
}
