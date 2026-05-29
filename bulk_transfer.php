<?php
require_once 'config/database.php';
require_once 'config/midtrans.php';
require_login();

// Hanya Admin (1) dan Accounting (3) yang boleh akses
if (!in_array((int)(current_user()['level'] ?? 99), [1, 3])) {
    redirect('index.php');
}

$page_title = 'Transfer Gaji Massal';
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-" . str_pad($bulan, 2, '0', STR_PAD_LEFT);

// Ambil data penggajian beserta info rekening karyawan
$result = $conn->query("
    SELECT p.no_penggajian, p.kd_karyawan, p.gaji_bersih, p.status_bayar,
           p.midtrans_status, p.midtrans_ref_no, p.waktu_transfer, p.midtrans_batch_id,
           k.nm_karyawan, k.no_rekening, k.nama_bank,
           j.nm_jabatan
    FROM penggajian p
    JOIN karyawan k ON p.kd_karyawan = k.kd_karyawan
    LEFT JOIN jabatan j ON k.kd_jabatan = j.kd_jabatan
    WHERE p.periode_penggajian = '$periode'
    ORDER BY k.nm_karyawan
");

$rows = [];
$total_belum = 0;
$total_nominal_belum = 0;
$total_sudah = 0;
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $rows[] = $r;
        if ($r['status_bayar'] === 'Belum') {
            $total_belum++;
            $total_nominal_belum += $r['gaji_bersih'];
        } else {
            $total_sudah++;
        }
    }
}

require_once 'includes/header.php';
?>

<style>
.midtrans-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600; }
.badge-queued    { background:#fff3cd; color:#856404; }
.badge-processed { background:#d1e7dd; color:#0f5132; }
.badge-failed    { background:#f8d7da; color:#842029; }
.badge-none      { background:#e9ecef; color:#495057; }

.summary-card { border-radius:16px; padding:20px 24px; color:#fff; margin-bottom:20px; }
.summary-card.pending  { background: linear-gradient(135deg,#f7971e,#ffd200); }
.summary-card.done     { background: linear-gradient(135deg,#11998e,#38ef7d); }
.summary-card.info-midtrans { background: linear-gradient(135deg,#4778ff,#a350d7); }

#transfer-log {
    max-height:250px; overflow-y:auto;
    background:#0d1117; color:#58a6ff; padding:14px;
    border-radius:10px; font-size:13px; font-family:monospace;
    display:none;
}
#transfer-log .log-ok   { color:#3fb950; }
#transfer-log .log-err  { color:#f85149; }
#transfer-log .log-info { color:#58a6ff; }
</style>

<div class="page-header">
    <div class="page-title">
        <h4><i class="fas fa-paper-plane me-2" style="color:#4778ff;"></i>Transfer Gaji Massal</h4>
        <h6>Disbursement gaji karyawan via Midtrans Iris</h6>
    </div>
    <div class="page-btn">
        <a href="penggajian_proses.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto"><label>Bulan</label>
                <select name="bulan" class="form-control">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                    <option value="<?= str_pad($i,2,'0',STR_PAD_LEFT) ?>" <?= str_pad($i,2,'0',STR_PAD_LEFT)==$bulan?'selected':'' ?>><?= bulanIndonesia($i) ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto"><label>Tahun</label>
                <select name="tahun" class="form-control">
                    <?php for ($y = 2020; $y <= date('Y'); $y++): ?>
                    <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select></div>
            <div class="col-auto"><button type="submit" class="btn btn-submit">Filter</button></div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-3">
    <div class="col-md-4">
        <div class="summary-card pending">
            <div style="font-size:13px;opacity:.85;">Belum Dibayar</div>
            <div style="font-size:26px;font-weight:700;"><?= $total_belum ?> karyawan</div>
            <div style="font-size:14px;"><?= formatRupiah($total_nominal_belum) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="summary-card done">
            <div style="font-size:13px;opacity:.85;">Sudah Dibayar</div>
            <div style="font-size:26px;font-weight:700;"><?= $total_sudah ?> karyawan</div>
            <div style="font-size:14px;">Periode <?= bulanIndonesia((int)$bulan) . ' ' . $tahun ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="summary-card info-midtrans">
            <div style="font-size:13px;opacity:.85;">Mode Midtrans</div>
            <div style="font-size:20px;font-weight:700;"><?= strtoupper(MIDTRANS_ENV ?? 'sandbox') ?></div>
            <div style="font-size:13px;">Iris Disbursement API</div>
        </div>
    </div>
</div>


<!-- Action Bar -->
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <button class="btn btn-submit" id="btn-transfer-all" <?= $total_belum==0?'disabled':'' ?>>
            <i class="fas fa-bolt me-1"></i> Transfer Semua Belum Bayar (<?= $total_belum ?>)
        </button>
        <button class="btn btn-info" id="btn-transfer-selected" disabled>
            <i class="fas fa-check-square me-1"></i> Transfer Terpilih
        </button>
        <button class="btn btn-secondary" id="btn-check-status" style="margin-left:auto;">
            <i class="fas fa-sync me-1"></i> Refresh Status
        </button>
        <span class="ms-2 text-muted small" id="selected-count"></span>
    </div>
</div>

<!-- Transfer Log -->
<div id="transfer-log" class="mb-3">
    <div class="log-info">> Midtrans Iris Disbursement Log</div>
</div>

<!-- Progress Bar -->
<div id="progress-wrap" class="mb-3" style="display:none;">
    <div class="progress" style="height:8px;border-radius:8px;">
        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="progress-bar" style="width:0%"></div>
    </div>
    <small class="text-muted" id="progress-text">Memproses transfer...</small>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body">
        <h6>Data Penggajian — <?= bulanIndonesia((int)$bulan) . ' ' . $tahun ?></h6>
        <div class="table-responsive">
            <table class="table datatable" id="tabel-gaji">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="cb-all"></th>
                        <th>Nama Karyawan</th>
                        <th>Jabatan</th>
                        <th>Gaji Bersih</th>
                        <th>Rekening</th>
                        <th>Bank</th>
                        <th>Status Bayar</th>
                        <th>Status Midtrans</th>
                        <th>Waktu Transfer</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $canTransfer = ($row['status_bayar'] === 'Belum') && $row['no_rekening'] && $row['nama_bank'];
                    $midStatus   = $row['midtrans_status'] ?? null;
                    ?>
                    <tr id="row-<?= $row['no_penggajian'] ?>" data-id="<?= $row['no_penggajian'] ?>">
                        <td>
                            <?php if ($canTransfer): ?>
                            <input type="checkbox" class="cb-item"
                                data-id="<?= $row['no_penggajian'] ?>"
                                data-nama="<?= htmlspecialchars($row['nm_karyawan']) ?>"
                                data-nominal="<?= $row['gaji_bersih'] ?>"
                                data-rekening="<?= htmlspecialchars($row['no_rekening']) ?>"
                                data-bank="<?= htmlspecialchars($row['nama_bank']) ?>">
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['nm_jabatan'] ?? '-') ?></td>
                        <td><strong><?= formatRupiah($row['gaji_bersih']) ?></strong></td>
                        <td>
                            <?php if ($row['no_rekening']): ?>
                                <?= htmlspecialchars($row['no_rekening']) ?>
                            <?php else: ?>
                                <span class="text-danger small"><i class="fas fa-exclamation-triangle"></i> Belum diisi</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['nama_bank'] ? strtoupper(htmlspecialchars($row['nama_bank'])) : '-' ?></td>
                        <td>
                            <span class="badges <?= $row['status_bayar']==='Sudah'?'bg-lightgreen':'bg-lightyellow' ?>">
                                <?= $row['status_bayar'] ?>
                            </span>
                        </td>
                        <td id="midstatus-<?= $row['no_penggajian'] ?>">
                            <?php if ($midStatus === 'processed'): ?>
                                <span class="midtrans-badge badge-processed"><i class="fas fa-check me-1"></i>Berhasil</span>
                            <?php elseif ($midStatus === 'queued'): ?>
                                <span class="midtrans-badge badge-queued"><i class="fas fa-clock me-1"></i>Queued</span>
                            <?php elseif ($midStatus === 'failed'): ?>
                                <span class="midtrans-badge badge-failed"><i class="fas fa-times me-1"></i>Gagal</span>
                            <?php else: ?>
                                <span class="midtrans-badge badge-none">—</span>
                            <?php endif; ?>
                        </td>
                        <td id="waktu-<?= $row['no_penggajian'] ?>">
                            <?= $row['waktu_transfer'] ? formatDate($row['waktu_transfer']) : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const PERIODE = '<?= $bulan ?>';
const TAHUN   = '<?= $tahun ?>';

// Checkbox all / selected
document.getElementById('cb-all').addEventListener('change', function () {
    document.querySelectorAll('.cb-item').forEach(cb => cb.checked = this.checked);
    updateSelectedCount();
});
document.querySelectorAll('.cb-item').forEach(cb => cb.addEventListener('change', updateSelectedCount));

function updateSelectedCount() {
    const n = document.querySelectorAll('.cb-item:checked').length;
    document.getElementById('selected-count').textContent = n > 0 ? `${n} karyawan dipilih` : '';
    document.getElementById('btn-transfer-selected').disabled = (n === 0);
}

// Logging
function log(msg, type = 'info') {
    const box = document.getElementById('transfer-log');
    box.style.display = 'block';
    const div = document.createElement('div');
    div.className = 'log-' + type;
    div.textContent = '> ' + msg;
    box.appendChild(div);
    box.scrollTop = box.scrollHeight;
}

// Collect items to transfer
function getSelectedItems() {
    return [...document.querySelectorAll('.cb-item:checked')].map(cb => ({
        id:       cb.dataset.id,
        nama:     cb.dataset.nama,
        nominal:  parseInt(cb.dataset.nominal),
        rekening: cb.dataset.rekening,
        bank:     cb.dataset.bank,
    }));
}

function getAllBelumItems() {
    return [...document.querySelectorAll('.cb-item')].map(cb => ({
        id:       cb.dataset.id,
        nama:     cb.dataset.nama,
        nominal:  parseInt(cb.dataset.nominal),
        rekening: cb.dataset.rekening,
        bank:     cb.dataset.bank,
    }));
}

// AJAX transfer
async function doTransfer(items) {
    if (!items.length) { alert('Tidak ada data untuk ditransfer.'); return; }

    const total = formatRupiah(items.reduce((s, i) => s + i.nominal, 0));
    if (!confirm(`Transfer gaji untuk ${items.length} karyawan?\nTotal: ${total}\n\nLanjutkan?`)) return;

    document.getElementById('progress-wrap').style.display = '';
    document.getElementById('btn-transfer-all').disabled = true;
    document.getElementById('btn-transfer-selected').disabled = true;

    log(`Memulai transfer untuk ${items.length} karyawan...`, 'info');

    let done = 0;
    for (const item of items) {
        log(`[${item.nama}] Mengirim ${formatRupiah(item.nominal)} → ${item.bank.toUpperCase()} ${item.rekening}...`, 'info');
        try {
            const res = await fetch('bulk_transfer_process.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'initiate',
                    no_penggajian: item.id,
                    bulan: PERIODE,
                    tahun: TAHUN,
                }),
            });
            const data = await res.json();
            if (data.success) {
                log(`[${item.nama}] ✓ Berhasil! Ref: ${data.ref_no ?? '-'}`, 'ok');
                updateRowStatus(item.id, data.midtrans_status ?? 'queued');
            } else {
                log(`[${item.nama}] ✗ Gagal: ${data.message}`, 'err');
                updateRowStatus(item.id, 'failed');
            }
        } catch (e) {
            log(`[${item.nama}] ✗ Error: ${e.message}`, 'err');
        }
        done++;
        const pct = Math.round(done / items.length * 100);
        document.getElementById('progress-bar').style.width = pct + '%';
        document.getElementById('progress-text').textContent = `Memproses ${done}/${items.length}...`;
    }

    log('Transfer selesai. Muat ulang halaman untuk melihat status terbaru.', 'info');
    document.getElementById('progress-text').textContent = 'Selesai! Refresh untuk update status.';
    document.getElementById('btn-transfer-all').disabled = false;
}

function updateRowStatus(id, status) {
    const el = document.getElementById('midstatus-' + id);
    if (!el) return;
    const badges = {
        'queued':    '<span class="midtrans-badge badge-queued"><i class="fas fa-clock me-1"></i>Queued</span>',
        'processed': '<span class="midtrans-badge badge-processed"><i class="fas fa-check me-1"></i>Berhasil</span>',
        'failed':    '<span class="midtrans-badge badge-failed"><i class="fas fa-times me-1"></i>Gagal</span>',
    };
    el.innerHTML = badges[status] ?? badges['queued'];
}

function formatRupiah(n) {
    return 'Rp ' + parseInt(n).toLocaleString('id-ID');
}

document.getElementById('btn-transfer-all').addEventListener('click', () => doTransfer(getAllBelumItems()));
document.getElementById('btn-transfer-selected').addEventListener('click', () => doTransfer(getSelectedItems()));

// Refresh status
document.getElementById('btn-check-status').addEventListener('click', async () => {
    log('Mengecek status transfer terkini...', 'info');
    const res = await fetch('bulk_transfer_process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'check_all', bulan: PERIODE, tahun: TAHUN }),
    });
    const data = await res.json();
    if (data.items) {
        data.items.forEach(item => {
            if (item.midtrans_status) updateRowStatus(item.no_penggajian, item.midtrans_status);
        });
        log(`Status diperbarui untuk ${data.items.length} item.`, 'ok');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
