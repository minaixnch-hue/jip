# Integrasi Transfer Gaji via Xendit

Sistem penggajian ini menggunakan **Xendit Disbursement API** untuk
melakukan transfer gaji karyawan (sebelumnya menggunakan Midtrans Iris).

## 1. File yang Terkait

| File | Fungsi |
|------|--------|
| `config/xendit.php` | Konfigurasi API key, environment, & webhook token Xendit |
| `config/XenditDisbursement.php` | Wrapper PHP untuk Xendit Disbursement API |
| `bulk_transfer.php` | Halaman UI transfer gaji massal |
| `bulk_transfer_process.php` | Endpoint AJAX (initiate / check status) |
| `xendit_callback.php` | Webhook receiver dari Xendit |
| `config/schema.sql` | Skema database (instalasi baru) |
| `config/migration_xendit.sql` | Migrasi dari skema Midtrans lama ke Xendit |

## 2. Konfigurasi

Buka [Dashboard Xendit](https://dashboard.xendit.co/) lalu:

1. **API Key** — Settings → API Keys. Buat *Secret Key* dengan izin
   *Money-out (Write)*.
2. **Webhook Token** — Settings → Webhooks. Salin *Webhook Verification Token*
   dan set URL disbursement ke:
   `https://DOMAIN-ANDA/sistempenggajian_baru/xendit_callback.php`

Isi nilai pada `config/xendit.php` **atau** (lebih aman) lewat environment
variable:

```bash
export XENDIT_ENV=test                 # 'test' atau 'live'
export XENDIT_SECRET_KEY=xnd_development_xxxxxxxx
export XENDIT_WEBHOOK_TOKEN=xxxxxxxxxxxxxxxx
export XENDIT_CALLBACK_URL=https://domain-anda/sistempenggajian_baru/xendit_callback.php
```

> Environment variable selalu menimpa nilai konstanta di file, sehingga
> kredensial asli tidak perlu ikut ter-commit.

## 3. Migrasi Database

- **Instalasi baru:** jalankan `config/schema.sql`.
- **Database lama (eks-Midtrans):** jalankan `config/migration_xendit.sql`
  untuk mengganti nama kolom `midtrans_*` menjadi `xendit_*` tanpa kehilangan
  data.

Kolom baru pada tabel `penggajian`:

| Kolom | Keterangan |
|-------|------------|
| `xendit_batch_id` | ID batch transfer (opsional) |
| `xendit_disbursement_id` | ID disbursement dari Xendit |
| `xendit_external_id` | `external_id` unik yang dikirim ke Xendit |
| `xendit_status` | `queued` \| `processed` \| `failed` |
| `waktu_transfer` | Waktu transaksi dibuat/diselesaikan |

## 4. Alur Transfer

1. Admin/Accounting buka **Penggajian → Transfer Gaji (Xendit)**.
2. Pilih karyawan (atau "Transfer Semua Belum Bayar").
3. Setiap item memanggil `bulk_transfer_process.php?action=initiate` yang
   membuat satu disbursement. `external_id` dipakai sebagai *idempotency key*
   sehingga transfer tidak terkirim ganda.
4. Status awal `PENDING` (queued). Saat dana terkirim, Xendit mengirim webhook
   `COMPLETED`/`FAILED` ke `xendit_callback.php` yang memperbarui
   `status_bayar` & `xendit_status` otomatis.
5. Tombol **Refresh Status** (`action=check_all`) dapat dipakai untuk menarik
   status terkini langsung dari Xendit bila webhook belum sampai.

## 5. Pemetaan Status

| Status Xendit | Status Internal | Badge |
|---------------|-----------------|-------|
| `PENDING` | `queued` | Diproses |
| `COMPLETED` | `processed` | Berhasil |
| `FAILED` | `failed` | Gagal |

## 6. Kode Bank

Pemetaan nama bank → kode Xendit ada di
`XenditDisbursement::normalizeBankCode()`. Catatan: **CIMB** dipetakan ke
`CIMB_NIAGA` sesuai kode bank Xendit. Daftar bank lengkap dapat diperoleh
via endpoint `GET /available_disbursements_banks`.
