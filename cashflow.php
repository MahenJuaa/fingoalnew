<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "config/koneksi.php";
require_once "includes/auth_user.php";

$userId = (int)$_SESSION['user_id'];

// --- state untuk edit form ---
$editId   = null;
$editRow  = null;
$errorTanggal = ''; // <-- untuk menyimpan pesan error tanggal

// jika klik tombol Edit (GET)
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM cashflow WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $editId, $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $editRow = mysqli_fetch_assoc($res) ?: null;
    mysqli_stmt_close($stmt);
}

// ==== default form state (sebelum POST) ====
$formTanggal  = $editRow['tanggal']  ?? date('Y-m-d');
$formNominal  = $editRow['nominal']  ?? '';
$formJenis    = $editRow['jenis']    ?? '';
$formKategori = $editRow['kategori'] ?? '';
$isEditing    = $editRow !== null;

// handle submit ADD / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = $_POST['action'] ?? 'add';
    $id       = (int)($_POST['id'] ?? 0);
    $tanggal  = $_POST['tanggal'] ?? '';
    $nominal  = (float)($_POST['nominal'] ?? 0);
    $jenis    = $_POST['jenis'] ?? '';
    $kategori = trim($_POST['kategori'] ?? '');

    // -------- VALIDASI TANGGAL DI SINI --------
    if ($tanggal === '') {
        $errorTanggal = "Tanggal wajib diisi.";
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $errorTanggal = "Format tanggal tidak valid. Format yang benar YYYY-MM-DD.";
    } else {
        list($y, $m, $d) = explode('-', $tanggal);

        if (!checkdate((int)$m, (int)$d, (int)$y)) {
            $errorTanggal = "Tanggal tidak valid. Silakan periksa kembali.";
        } elseif ($y < 1900 || $y > 2100) {
            $errorTanggal = "Tahun harus antara 1900 dan 2100.";
        }
    }

    // kalau tanggal salah → kosongkan field tanggal & JANGAN insert/update
    if ($errorTanggal !== '') {
        $formTanggal  = '';              // <- auto terhapus
        $formNominal  = $nominal;
        $formJenis    = $jenis;
        $formKategori = $kategori;
        $isEditing    = ($action === 'update' && $id > 0);
        // tidak redirect, cukup lanjut ke bawah supaya form tampil lagi
    } else {
        // -------- kalau tanggal valid, baru boleh ke DB --------
        if ($nominal > 0 && in_array($jenis, ['income', 'outcome'], true)) {
            if ($action === 'update' && $id > 0) {
                // UPDATE
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE cashflow 
                     SET tanggal = ?, nominal = ?, jenis = ?, kategori = ?
                     WHERE id = ? AND user_id = ?"
                );
                mysqli_stmt_bind_param($stmt, "sdssii",
                    $tanggal, $nominal, $jenis, $kategori, $id, $userId
                );
            } else {
                // INSERT (ADD)
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO cashflow(user_id, tanggal, nominal, jenis, kategori, created_at)
                     VALUES(?,?,?,?,?,NOW())"
                );
                mysqli_stmt_bind_param($stmt, "isdss",
                    $userId, $tanggal, $nominal, $jenis, $kategori
                );
            }

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        // sukses → balik ke halaman yang sama (bersih, tanpa POST)
        header("Location: cashflow.php");
        exit;
    }
}

// delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM cashflow WHERE id=$id AND user_id=$userId");
    header("Location: cashflow.php");
    exit;
}

// data list per bulan
$res = mysqli_query($conn, "
    SELECT * FROM cashflow 
    WHERE user_id = $userId 
    ORDER BY tanggal DESC, id DESC
");

$rowsByMonth = [];
$monthStats  = [];

while ($r = mysqli_fetch_assoc($res)) {
    $ts       = strtotime($r['tanggal']);
    $monthKey = date('Y-m', $ts);

    $rowsByMonth[$monthKey][] = $r;

    if (!isset($monthStats[$monthKey])) {
        $monthStats[$monthKey] = ['income' => 0, 'outcome' => 0];
    }
    if ($r['jenis'] === 'income') {
        $monthStats[$monthKey]['income']  += (float)$r['nominal'];
    } else {
        $monthStats[$monthKey]['outcome'] += (float)$r['nominal'];
    }
}
krsort($rowsByMonth);

function bulanIndo($monthKey) {
    static $bulan = [
        '01' => 'Januari','02' => 'Februari','03' => 'Maret','04' => 'April',
        '05' => 'Mei','06' => 'Juni','07' => 'Juli','08' => 'Agustus',
        '09' => 'September','10' => 'Oktober','11' => 'November','12' => 'Desember',
    ];
    [$year, $m] = explode('-', $monthKey);
    return ($bulan[$m] ?? $monthKey) . " " . $year;
}

// summary bulan ini
$currentMonth = date('Y-m');
$q = mysqli_query($conn, "
    SELECT 
        SUM(CASE WHEN jenis='income' THEN nominal ELSE 0 END) AS income,
        SUM(CASE WHEN jenis='outcome' THEN nominal ELSE 0 END) AS outcome
    FROM cashflow
    WHERE user_id=$userId AND DATE_FORMAT(tanggal,'%Y-%m')='$currentMonth'
");
$sum     = mysqli_fetch_assoc($q);
$income  = (float)($sum['income'] ?? 0);
$outcome = (float)($sum['outcome'] ?? 0);

if ($income > 0) {
    $incomePercent  = 100;
    $outcomePercent = round($outcome / $income * 100);
} else {
    $incomePercent = 0;
    $outcomePercent = 0;
}

// ==== form state (prefill kalau edit) ====
$formTanggal  = $editRow['tanggal']  ?? date('Y-m-d');
$formNominal  = $editRow['nominal']  ?? '';
$formJenis    = $editRow['jenis']    ?? '';
$formKategori = $editRow['kategori'] ?? '';
$isEditing    = $editRow !== null;
$pageTitle = "Cashflow - FinGoal";

require_once "includes/header.php";
require_once "includes/navbar_user.php";
?>

<style>
    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.4) !important; /* Putih Transparan */
        opacity: 1;
    }
</style>

<div class="container mt-4 mb-5">
    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="fg-card">
                <h5 class="mb-3"><?= $isEditing ? 'Edit Transaksi' : 'Input Cashflow' ?></h5>
                <p class="text-muted small mb-3">Catat pemasukan dan pengeluaran harian Anda.</p>
                
                <form method="post" class="fg-form">
                    <input type="hidden" name="action" value="<?= $isEditing ? 'update' : 'add' ?>">
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input
                            type="date"
                            name="tanggal"
                            class="form-control <?= $errorTanggal ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($formTanggal) ?>"
                            required
                        >
                        <?php if ($errorTanggal): ?>
                            <div class="invalid-feedback" style="display:block;">
                                <?= htmlspecialchars($errorTanggal) ?>
                            </div>
                        <?php endif; ?>
                    </div>


                    <div class="mb-3">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" name="nominal" class="form-control" min="1"
                            value="<?= htmlspecialchars($formNominal) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select" required>
                            <option value="">-- pilih --</option>
                            <option value="income"  <?= $formJenis === 'income'  ? 'selected' : '' ?>>IN (Pemasukan)</option>
                            <option value="outcome" <?= $formJenis === 'outcome' ? 'selected' : '' ?>>OUT (Pengeluaran)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kategori (opsional)</label>
                        <input type="text" name="kategori" class="form-control"
                            placeholder="Contoh: gaji, makan, hiburan..."
                            value="<?= htmlspecialchars($formKategori) ?>">
                    </div>

                    <button type="submit" class="fg-btn-primary w-100">
                        <?= $isEditing ? 'Update Data' : 'Simpan' ?>
                    </button>

                    <?php if ($isEditing): ?>
                        <div class="text-center mt-2">
                            <a href="cashflow.php" class="text-muted small">Batal edit</a>
                        </div>
                    <?php endif; ?>
                </form>

                <div class="fg-card-soft mt-4">
                    <h6 class="mb-2">Ringkasan Bulan Ini</h6>
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Income</span><span><?= $incomePercent ?>%</span>
                    </div>
                    <div class="fg-progress mb-3">
                        <div class="fg-progress-bar" style="width: <?= $incomePercent ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Outcome</span><span><?= $outcomePercent ?>%</span>
                    </div>
                    <div class="fg-progress">
                        <div class="fg-progress-bar" style="width: <?= $outcomePercent ?>%; background: linear-gradient(90deg,#ff4b6a,#fb923c);"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="fg-card h-100">
                <h5 class="mb-3">Riwayat Transaksi</h5>
                
                <?php if ($rowsByMonth): ?>
                    <?php foreach ($rowsByMonth as $monthKey => $rowsInMonth): 
                        $label    = bulanIndo($monthKey);
                        $inMonth  = $monthStats[$monthKey]['income']  ?? 0;
                        $outMonth = $monthStats[$monthKey]['outcome'] ?? 0;
                    ?>
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-baseline mb-2 border-bottom border-secondary pb-1">
                                <h6 class="mb-0 text-info"><?= htmlspecialchars($label) ?></h6>
                                <small class="text-muted" style="font-size: 0.75rem;">
                                    In: <span class="text-success">Rp <?= number_format($inMonth,0,',','.') ?></span> | 
                                    Out: <span class="text-danger">Rp <?= number_format($outMonth,0,',','.') ?></span>
                                </small>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-dark table-striped align-middle fg-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jenis</th>
                                            <th>Kategori</th>
                                            <th>Nominal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rowsInMonth as $r): ?>
                                        <tr>
                                            <td class="text-muted small"><?= date('d/m', strtotime($r['tanggal'])) ?></td>
                                            <td>
                                                <?php if ($r['jenis'] === 'income'): ?>
                                                    <span class="badge bg-success text-uppercase" style="font-size: 0.7rem;">Income</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger text-uppercase" style="font-size: 0.7rem;">Outcome</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($r['kategori'] ?: '-') ?></td>
                                            <td>Rp <?= number_format($r['nominal'],0,',','.') ?></td>
                                            <td class="text-end">
                                                <a href="?edit=<?= $r['id'] ?>" class="btn btn-sm btn-outline-light me-1" style="font-size: 0.7rem;">Edit</a>
                                                <a href="?delete=<?= $r['id'] ?>" 
                                                   data-confirm="Hapus transaksi ini?" 
                                                   class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <img src="assets/img/fingoal.png" alt="Empty" height="50" class="mb-3 opacity-25" style="filter: grayscale(1);">
                        <p>Belum ada data cashflow. Yuk mulai catat!</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>