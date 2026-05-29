<?php
// ============================================================
// KONFIGURASI MIDTRANS IRIS (Disbursement / Payout API)
// Ganti nilai di bawah dengan API key dari dashboard Midtrans
// Sandbox: https://app.sandbox.midtrans.com/
// Production: https://app.midtrans.com/
// ============================================================

define('MIDTRANS_ENV', 'sandbox'); // 'sandbox' atau 'production'

// Sandbox Keys
define('MIDTRANS_IRIS_API_KEY_SANDBOX', 'IRIS-SANDBOX-Mid-client-2b1W9kkhaJ8GR3ej');
define('MIDTRANS_IRIS_MERCHANT_KEY_SANDBOX', 'MERCHANT-SANDBOX-Mid-server-Tn8W5bvn3pW4AvFkd48RmNPg');

// Production Keys
define('MIDTRANS_IRIS_API_KEY_PROD', 'IRIS-PROD-xxxx-YOUR-KEY-HERE');
define('MIDTRANS_IRIS_MERCHANT_KEY_PROD', 'MERCHANT-PROD-xxxx-YOUR-KEY-HERE');

// Active keys (ditentukan oleh MIDTRANS_ENV)
define('MIDTRANS_IRIS_API_KEY', MIDTRANS_ENV === 'production' ? MIDTRANS_IRIS_API_KEY_PROD : MIDTRANS_IRIS_API_KEY_SANDBOX);
define('MIDTRANS_IRIS_MERCHANT_KEY', MIDTRANS_ENV === 'production' ? MIDTRANS_IRIS_MERCHANT_KEY_PROD : MIDTRANS_IRIS_MERCHANT_KEY_SANDBOX);

// Midtrans Iris Base URL
define('MIDTRANS_IRIS_BASE_URL', MIDTRANS_ENV === 'production'
    ? 'https://app.midtrans.com/iris/api/v1/'
    : 'https://app.sandbox.midtrans.com/iris/api/v1/');

// Callback / Webhook URL (ubah sesuai domain Anda)
// Pastikan URL ini bisa diakses dari internet (bukan localhost)
define('MIDTRANS_CALLBACK_URL', 'http://YOUR-DOMAIN.COM/sistempenggajian_baru/midtrans_callback.php');
