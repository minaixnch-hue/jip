<?php
require_once 'config/database.php';
require_login();

$user = current_user();
$current_level = (int)($user['level'] ?? 5);
$kd_kar_session = $user['kd_karyawan'] ?? '';

// 1. Logic: Tambah Pinjaman (Karyawan)
if (isset($_POST['tambah_pinjaman'])) {
    $kd_kar = ($current_level == 5) ? $kd_kar_session : sanitize($conn, $_POST['kd_karyawan']);
    $tgl    = date('Y-m-d');
    $bp     = (int)$_POST['besar_pinjaman'];
    $ket    = sanitize($conn, $_POST['keterangan']);
    $ku     = $user['kd_user'] ?? '';

    $conn->query("INSERT INTO peminjaman (kd_karyawan, tanggal, besar_pinjaman, keterangan, status, status_lunas, kd_user) 
                  VALUES ('$kd_kar', '$tgl', $bp, '$ket', 'Pending', 'Hutang', '$ku')");
    
    $_SESSION['msg'] = "Permohonan pinjaman berhasil diajukan!";
    redirect('peminjaman.php');
}

// 2. Logic: Approve Pinjaman (Admin/HRD/Accounting)
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $no_pjm = 'PJM' . str_pad($id, 4, '0', STR_PAD_LEFT);
    $conn->query("UPDATE peminjaman SET status='Disetujui', no_pinjaman='$no_pjm' WHERE id=$id");
    $_SESSION['msg'] = "Pinjaman disetujui! No: $no_pjm";
    redirect('peminjaman.php');
}

// 3. Logic: Tolak Pinjaman
if (isset($_GET['tolak'])) {
    $id = (int)$_GET['tolak'];
    $conn->query("UPDATE peminjaman SET status='Ditolak' WHERE id=$id");
    $_SESSION['msg'] = "Pinjaman ditolak.";
    redirect('peminjaman.php');
}

// 4. Logic: Mark as Lunas
if (isset($_GET['lunas'])) {
    $id = (int)$_GET['lunas'];
    $conn->query("UPDATE peminjaman SET status_lunas='Lunas' WHERE id=$id");
    $_SESSION['msg'] = "Pinjaman telah dilunasi!";
    redirect('peminjaman.php');
}

// 5. Logic: Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM peminjaman WHERE id=$id");
    $_SESSION['msg'] = "Data pinjaman dihapus!";
    redirect('peminjaman.php');
}

$page_title = 'Pinjaman';
require_once 'includes/header.php';

// Load Data
if ($current_level == 5) {
    // Karyawan hanya lihat miliknya
    $query = "SELECT p.*, k.nm_karyawan FROM peminjaman p JOIN karyawan k ON p.kd_karyawan=k.kd_karyawan WHERE p.kd_karyawan='$kd_kar_session' ORDER BY p.id DESC";
} else {
    // Admin/Lainnya lihat semua
    $query = "SELECT p.*, k.nm_karyawan FROM peminjaman p JOIN karyawan k ON p.kd_karyawan=k.kd_karyawan ORDER BY p.id DESC";
}
$list_pinjaman = $conn->query($query);
?>

<div class="page-header">
    <div class="page-title">
        <h4>Manajemen Pinjaman</h4>
        <h6>Kelola permohonan dan data pinjaman</h6>
    </div>
    <div class="page-btn">
        <button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <img src="assets/img/icons/plus.svg" alt="img" class="me-1"> Tambah Pinjaman
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>No Pinjaman</th>
                        <th>Karyawan</th>
                        <th>Tanggal</th>
                        <th>Besar Pinjaman</th>
                        <th>Keterangan</th>
                        <th>Status Approval</th>
                        <th>Status Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $list_pinjaman->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['no_pinjaman'] ?: '<span class="text-muted"><i>Pending</i></span>' ?></td>
                        <td><?= htmlspecialchars($row['nm_karyawan']) ?></td>
                        <td><?= formatDate($row['tanggal']) ?></td>
                        <td><?= formatRupiah($row['besar_pinjaman']) ?></td>
                        <td><?= htmlspecialchars($row['keterangan']) ?></td>
                        <td>
                            <span class="badges <?= $row['status']=='Pending'?'bg-lightyellow':($row['status']=='Disetujui'?'bg-lightgreen':'bg-lightred') ?>">
                                <?= $row['status'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="badges <?= $row['status_lunas']=='Lunas'?'bg-lightgreen':'bg-lightred' ?>">
                                <?= $row['status_lunas'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($current_level != 5): // Role Admin/HRD/Acc ?>
                                <?php if ($row['status'] == 'Pending'): ?>
                                    <a class="me-2 btn btn-sm btn-success p-1" href="peminjaman.php?approve=<?= $row['id'] ?>" onclick="return confirm('Setujui pinjaman?')">
                                        <i class="fas fa-check text-white"></i>
                                    </a>
                                    <a class="me-2 btn btn-sm btn-danger p-1" href="peminjaman.php?tolak=<?= $row['id'] ?>" onclick="return confirm('Tolak pinjaman?')">
                                        <i class="fas fa-times text-white"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($row['status'] == 'Disetujui' && $row['status_lunas'] == 'Hutang'): ?>
                                    <a class="me-2 btn btn-sm btn-info p-1" href="peminjaman.php?lunas=<?= $row['id'] ?>" onclick="return confirm('Tandai Lunas?')">
                                        <i class="fas fa-money-bill-wave text-white"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="peminjaman.php?delete=<?= $row['id'] ?>" onclick="return confirm('Hapus data?')">
                                    <img src="assets/img/icons/delete.svg" alt="delete">
                                </a>
                            <?php else: // Role Karyawan ?>
                                <?php if ($row['status'] == 'Pending'): ?>
                                    <a href="peminjaman.php?delete=<?= $row['id'] ?>" onclick="return confirm('Batalkan permohonan?')">
                                        <img src="assets/img/icons/delete.svg" alt="delete">
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Form Pinjaman</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($current_level != 5): ?>
                    <div class="mb-3">
                        <label class="form-label">Karyawan</label>
                        <select name="kd_karyawan" class="form-control select" required>
                            <option value="">-- Pilih Karyawan --</option>
                            <?php 
                            $kars = $conn->query("SELECT kd_karyawan, nm_karyawan FROM karyawan ORDER BY nm_karyawan");
                            while($k = $kars->fetch_assoc()): ?>
                            <option value="<?= $k['kd_karyawan'] ?>"><?= $k['kd_karyawan'] ?> - <?= $k['nm_karyawan'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Besar Pinjaman (Rp)</label>
                        <input type="number" name="besar_pinjaman" class="form-control" required min="100000" step="50000">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_pinjaman" class="btn btn-primary">Ajukan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
