<?php
/**
 * MidtransIris - PHP wrapper untuk Midtrans Iris Disbursement API
 * Dokumentasi: https://iris-docs.midtrans.com/
 */
class MidtransIris
{
    private string $apiKey;
    private string $merchantKey;
    private string $baseUrl;

    public function __construct()
    {
        require_once __DIR__ . '/midtrans.php';
        $this->apiKey      = MIDTRANS_IRIS_API_KEY;
        $this->merchantKey = MIDTRANS_IRIS_MERCHANT_KEY;
        $this->baseUrl     = MIDTRANS_IRIS_BASE_URL;
    }

    // ----------------------------------------------------------------
    // HTTP Request helper
    // ----------------------------------------------------------------
    private function request(string $method, string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . ltrim($endpoint, '/');
        $ch  = curl_init($url);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->apiKey . ':'),
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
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

        $decoded['http_code'] = $httpCode;
        return $decoded;
    }

    // ----------------------------------------------------------------
    // Ping (cek koneksi ke Midtrans Iris)
    // ----------------------------------------------------------------
    public function ping(): array
    {
        return $this->request('GET', 'ping');
    }

    // ----------------------------------------------------------------
    // Cek saldo (balance) akun Midtrans Iris
    // ----------------------------------------------------------------
    public function getBalance(): array
    {
        return $this->request('GET', 'balance');
    }

    // ----------------------------------------------------------------
    // Buat / daftarkan beneficiary (penerima transfer)
    // ----------------------------------------------------------------
    public function createBeneficiary(array $params): array
    {
        // $params: alias_name, name, account, bank, email
        return $this->request('POST', 'beneficiaries', $params);
    }

    // ----------------------------------------------------------------
    // Update beneficiary yang sudah ada
    // ----------------------------------------------------------------
    public function updateBeneficiary(string $aliasName, array $params): array
    {
        return $this->request('PATCH', 'beneficiaries/' . $aliasName, $params);
    }

    // ----------------------------------------------------------------
    // List beneficiary yang sudah terdaftar
    // ----------------------------------------------------------------
    public function listBeneficiaries(): array
    {
        return $this->request('GET', 'beneficiaries');
    }

    // ----------------------------------------------------------------
    // Buat payout / disbursement (single atau batch)
    // ----------------------------------------------------------------
    public function createPayouts(array $payouts): array
    {
        /*
         * $payouts = [
         *   ['beneficiary_name'=>'...', 'beneficiary_account'=>'...', 'beneficiary_bank'=>'bca',
         *    'beneficiary_email'=>'...', 'amount'=>'5000000', 'notes'=>'Gaji Maret 2026'],
         *   ...
         * ]
         */
        return $this->request('POST', 'payouts', ['payouts' => $payouts]);
    }

    // ----------------------------------------------------------------
    // Approve payout (untuk akun dengan dual-approval)
    // ----------------------------------------------------------------
    public function approvePayouts(array $referenceNos): array
    {
        return $this->request('POST', 'payouts/approve', [
            'reference_nos' => $referenceNos,
            'otp'           => '335163', // Sandbox OTP
        ]);
    }

    // ----------------------------------------------------------------
    // Detail / status satu payout
    // ----------------------------------------------------------------
    public function getPayoutDetails(string $referenceNo): array
    {
        return $this->request('GET', 'payouts/' . $referenceNo);
    }

    // ----------------------------------------------------------------
    // Daftar payouts (dengan filter opsional)
    // ----------------------------------------------------------------
    public function listPayouts(string $fromDate = '', string $toDate = ''): array
    {
        $query = '';
        if ($fromDate && $toDate) {
            $query = '?from_date=' . $fromDate . '&to_date=' . $toDate;
        }
        return $this->request('GET', 'payouts' . $query);
    }

    // ----------------------------------------------------------------
    // Validasi callback/webhook dari Midtrans
    // ----------------------------------------------------------------
    public function validateCallback(string $body, string $xCallbackToken): bool
    {
        $expected = hash('sha512', $body . $this->merchantKey);
        return hash_equals($expected, $xCallbackToken);
    }

    // ----------------------------------------------------------------
    // Utilitas: normalize kode bank
    // ----------------------------------------------------------------
    public static function normalizeBankCode(string $bank): string
    {
        $map = [
            'BCA'     => 'bca',
            'BNI'     => 'bni',
            'BRI'     => 'bri',
            'MANDIRI' => 'mandiri',
            'CIMB'    => 'cimb',
            'DANAMON' => 'danamon',
            'PERMATA' => 'permata',
            'BSI'     => 'bsi',
            'BTN'     => 'btn',
            'OCBC'    => 'ocbc',
            'MEGA'    => 'mega',
        ];
        $upper = strtoupper(trim($bank));
        return $map[$upper] ?? strtolower($bank);
    }
}
