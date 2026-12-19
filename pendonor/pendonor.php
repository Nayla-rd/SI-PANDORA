<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Memanggil koneksi dari folder config
include '../config/koneksi.php';
$koneksi = $conn;

$pesan_error = '';

// =========================
// 1. PROSES TAMBAH DATA
// =========================
if (isset($_POST['simpan'])) {
    $nik            = mysqli_real_escape_string($koneksi, $_POST['nik']);
    $nama           = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $golongan_darah = mysqli_real_escape_string($koneksi, $_POST['golongan_darah']);
    $no_hp          = mysqli_real_escape_string($koneksi, $_POST['no_hp']);
    
    // Cek apakah NIK sudah terdaftar
    $cek_nik = mysqli_query($koneksi, "SELECT id_pendonor FROM pendonor WHERE nik = '$nik'");
    if (mysqli_num_rows($cek_nik) > 0) {
        $pesan_error = "NIK <strong>$nik</strong> sudah terdaftar. Silakan gunakan NIK lain.";
    } else {
        // Jika terakhir_donor kosong, simpan sebagai NULL
        $terakhir_donor = !empty($_POST['terakhir_donor'])
            ? "'" . mysqli_real_escape_string($koneksi, $_POST['terakhir_donor']) . "'"
            : "NULL";

        $query_tambah = "INSERT INTO pendonor (nama, nik, no_hp, golongan_darah, terakhir_donor) 
                         VALUES ('$nama', '$nik', '$no_hp', '$golongan_darah', $terakhir_donor)";
        mysqli_query($koneksi, $query_tambah);
        header("Location: pendonor.php");
        exit;
    }
}

// =========================
// 2. PROSES EDIT DATA
// =========================
if (isset($_POST['update'])) {
    $id_pendonor    = (int) $_POST['id_pendonor'];
    $nik            = mysqli_real_escape_string($koneksi, $_POST['nik']);
    $nama           = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $golongan_darah = mysqli_real_escape_string($koneksi, $_POST['golongan_darah']);
    $no_hp          = mysqli_real_escape_string($koneksi, $_POST['no_hp']);

    // Cek apakah NIK sudah dipakai pendonor LAIN
    $cek_nik = mysqli_query($koneksi, "SELECT id_pendonor FROM pendonor WHERE nik = '$nik' AND id_pendonor != $id_pendonor");
    if (mysqli_num_rows($cek_nik) > 0) {
        $pesan_error = "NIK <strong>$nik</strong> sudah digunakan oleh pendonor lain.";
    } else {
        // Jika terakhir_donor kosong, simpan sebagai NULL
        $terakhir_donor = !empty($_POST['terakhir_donor'])
            ? "'" . mysqli_real_escape_string($koneksi, $_POST['terakhir_donor']) . "'"
            : "NULL";

        $query_edit = "UPDATE pendonor SET 
                        nama = '$nama',
                        nik = '$nik',
                        no_hp = '$no_hp',
                        golongan_darah = '$golongan_darah',
                        terakhir_donor = $terakhir_donor
                       WHERE id_pendonor = $id_pendonor";
        mysqli_query($koneksi, $query_edit);
        header("Location: pendonor.php");
        exit;
    }
}

// =========================
// 3. PROSES HAPUS DATA
// =========================
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pendonor WHERE id_pendonor = $id_hapus");
    header("Location: pendonor.php");
    exit;
}

// =========================
// 4. CEK MODE EDIT
// =========================
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $res_edit = mysqli_query($koneksi, "SELECT * FROM pendonor WHERE id_pendonor = $id_edit");
    $edit_data = mysqli_fetch_assoc($res_edit);
}

// =========================
// 5. PENGATURAN URUTAN & PENCARIAN
// =========================
$urutan = (isset($_GET['urutan']) && $_GET['urutan'] == 'ASC') ? 'ASC' : 'DESC';
$cari   = isset($_GET['cari']) ? trim($_GET['cari']) : '';

if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($koneksi, $cari);
    $sql = "SELECT * FROM pendonor 
            WHERE nama LIKE '%$cari_esc%' 
               OR nik LIKE '%$cari_esc%' 
               OR golongan_darah LIKE '%$cari_esc%' 
            ORDER BY id_pendonor $urutan";
} else {
    $sql = "SELECT * FROM pendonor ORDER BY id_pendonor $urutan";
}

$query = mysqli_query($koneksi, $sql);
$no    = ($urutan == 'DESC') ? mysqli_num_rows($query) : 1;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pendonor - SI-PANDORA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <h3 class="mb-4 fw-bold text-danger">Manajemen Data Pendonor <span class="text-muted fw-normal">| SI-PANDORA</span></h3>

    <?php if ($pesan_error !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $pesan_error; ?>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH / EDIT PENDONOR -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <?= $edit_data ? 'Edit Data Pendonor' : 'Tambah Data Pendonor'; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id_pendonor" value="<?= $edit_data['id_pendonor']; ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">NIK (16 Digit)</label>
                        <input type="text" name="nik" class="form-control" maxlength="16" minlength="16" required
                               value="<?= $edit_data ? htmlspecialchars($edit_data['nik']) : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nama Pendonor</label>
                        <input type="text" name="nama" class="form-control" required
                               value="<?= $edit_data ? htmlspecialchars($edit_data['nama']) : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Golongan Darah</label>
                        <select name="golongan_darah" class="form-select" required>
                            <?php
                            $gol_list = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach ($gol_list as $gol):
                                $selected = ($edit_data && $edit_data['golongan_darah'] == $gol) ? 'selected' : '';
                            ?>
                                <option value="<?= $gol; ?>" <?= $selected; ?>><?= $gol; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" maxlength="20"
                               value="<?= $edit_data ? htmlspecialchars($edit_data['no_hp'] ?? '') : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Terakhir Donor <small class="text-muted">(Opsional)</small></label>
                        <input type="date" name="terakhir_donor" class="form-control"
                               value="<?= $edit_data ? ($edit_data['terakhir_donor'] ?? '') : ''; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end gap-2">
                        <?php if ($edit_data): ?>
                            <button type="submit" name="update" class="btn btn-warning">Update Data</button>
                            <a href="pendonor.php" class="btn btn-secondary">Batal</a>
                        <?php else: ?>
                            <button type="submit" name="simpan" class="btn btn-danger">Simpan Data</button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TABEL DATA PENDONOR -->
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Daftar Pendonor</span>
            <!-- Form Pencarian & Dropdown Opsi Urutan -->
            <form method="GET" action="" class="d-flex flex-wrap align-items-center gap-2 mb-0">
                <input type="text" name="cari" class="form-control form-control-sm" style="width: 220px;"
                       placeholder="Cari nama / NIK / gol. darah..." 
                       value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn btn-sm btn-danger">Cari</button>
                <?php if ($cari !== ''): ?>
                    <a href="pendonor.php?urutan=<?= $urutan; ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>

                <label class="small text-muted mb-0 ms-2">Urutkan:</label>
                <select name="urutan" onchange="this.form.submit()" class="form-select form-select-sm w-auto">
                    <option value="DESC" <?= ($urutan == 'DESC') ? 'selected' : ''; ?>>Terbaru (DESC)</option>
                    <option value="ASC" <?= ($urutan == 'ASC') ? 'selected' : ''; ?>>Terlama (ASC)</option>
                </select>
            </form>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 text-center" style="table-layout: fixed; width: 100%;">
                <thead class="table-light align-middle text-nowrap">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 9%;">ID</th>
                        <th style="width: 14%;">NIK</th>
                        <th style="width: 19%;">Nama</th>
                        <th style="width: 9%;">Gol. Darah</th>
                        <th style="width: 11%;">No. HP</th>
                        <th style="width: 11%;">Terakhir Donor</th>
                        <th style="width: 12%;">Status Kelayakan</th>
                        <th style="width: 10%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($query)): ?>
                            <?php
                            // Logika cek jeda 90 hari (mendukung NULL / belum pernah donor)
                            if (empty($row['terakhir_donor'])) {
                                $tgl_tampil  = '-';
                                $status_html = '<span class="badge bg-success">Siap Donor (Baru)</span>';
                            } else {
                                $tgl_donor   = new DateTime($row['terakhir_donor']);
                                $hari_ini    = new DateTime();
                                $selisih     = $tgl_donor->diff($hari_ini)->days;
                                $boleh_donor = ($hari_ini >= $tgl_donor && $selisih >= 90);
                                $tgl_tampil  = date('d-m-Y', strtotime($row['terakhir_donor']));

                                if ($boleh_donor) {
                                    $status_html = '<span class="badge bg-success">Siap Donor (' . $selisih . ' hari)</span>';
                                } else {
                                    $status_html = '<span class="badge bg-secondary">Belum Boleh (' . $selisih . ' hari)</span>';
                                }
                            }
                            ?>
                            <tr>
                                <td><?= ($urutan == 'DESC') ? $no-- : $no++; ?></td>
                                <td class="fw-semibold">PDN-<?= str_pad($row['id_pendonor'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?= htmlspecialchars($row['nik']); ?></td>
                                <td class="text-start text-break"><?= htmlspecialchars($row['nama']); ?></td>
                                <td><span class="badge bg-danger"><?= htmlspecialchars($row['golongan_darah']); ?></span></td>
                                <td><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></td>
                                <td><?= $tgl_tampil; ?></td>
                                <td><?= $status_html; ?></td>
                                <td>
                                    <a href="pendonor.php?edit=<?= $row['id_pendonor']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="pendonor.php?hapus=<?= $row['id_pendonor']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Yakin ingin menghapus data pendonor ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-3">
                                <?= $cari !== '' ? 'Data pendonor dengan kata kunci "' . htmlspecialchars($cari) . '" tidak ditemukan.' : 'Belum ada data pendonor.'; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
