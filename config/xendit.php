<?php
/**
 * ============================================================
 * KONFIGURASI XENDIT (Disbursement / Payout API)
 * ------------------------------------------------------------
 * Ganti nilai di bawah dengan API Key dari Xendit Dashboard:
 *   Test  : https://dashboard.xendit.co/  (Mode: Test)
 *   Live  : https://dashboard.xendit.co/  (Mode: Live)
 *
 * Dokumentasi: https://docs.xendit.co/docs/integration-payouts
 *
 * Catatan keamanan:
 *   - Secret Key & Webhook Token sebaiknya diisi melalui environment
 *     variable (XENDIT_SECRET_KEY, XENDIT_WEBHOOK_TOKEN) agar tidak
 *     ter-commit ke repository. Nilai konstanta di bawah dipakai
 *     sebagai fallback untuk lingkungan development.
 * ============================================================
 */

// Lingkungan aktif: 'test' atau 'live'
define('XENDIT_ENV', getenv('XENDIT_ENV') ?: 'test');

// ------------------------------------------------------------
// API Secret Key (dipakai untuk Basic Auth ke Xendit)
//   Test : xnd_development_xxxxxxxxxxxxxxxxxxxxxxxxxxxx
//   Live : xnd_production_xxxxxxxxxxxxxxxxxxxxxxxxxxxxx
// ------------------------------------------------------------
define('XENDIT_SECRET_KEY_TEST', getenv('XENDIT_SECRET_KEY_TEST')
    ?: 'xnd_development_REPLACE_WITH_YOUR_TEST_SECRET_KEY');

define('XENDIT_SECRET_KEY_LIVE', getenv('XENDIT_SECRET_KEY_LIVE')
    ?: 'xnd_production_REPLACE_WITH_YOUR_LIVE_SECRET_KEY');

// Key aktif (ditentukan oleh XENDIT_ENV). Bisa di-override langsung
// via environment variable XENDIT_SECRET_KEY.
define('XENDIT_SECRET_KEY', getenv('XENDIT_SECRET_KEY') ?: (
    XENDIT_ENV === 'live' ? XENDIT_SECRET_KEY_LIVE : XENDIT_SECRET_KEY_TEST
));

// ------------------------------------------------------------
// Webhook Verification Token (dari Dashboard → Settings → Webhooks)
// Dipakai untuk memvalidasi header "x-callback-token".
// ------------------------------------------------------------
define('XENDIT_WEBHOOK_TOKEN', getenv('XENDIT_WEBHOOK_TOKEN')
    ?: 'REPLACE_WITH_YOUR_WEBHOOK_VERIFICATION_TOKEN');

// ------------------------------------------------------------
// Base URL API Xendit (sama untuk test & live; mode ditentukan oleh key)
// ------------------------------------------------------------
define('XENDIT_BASE_URL', 'https://api.xendit.co');

// ------------------------------------------------------------
// Callback / Webhook URL (untuk referensi setup di Dashboard).
// Pastikan URL ini bisa diakses dari internet (bukan localhost).
// ------------------------------------------------------------
define('XENDIT_CALLBACK_URL', getenv('XENDIT_CALLBACK_URL')
    ?: 'https://YOUR-DOMAIN.COM/sistempenggajian_baru/xendit_callback.php');
