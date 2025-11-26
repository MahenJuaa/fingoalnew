<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "config/koneksi.php";
require_once "includes/auth_user.php";

$userId = (int)$_SESSION['user_id'];
$message = "";
$msg_type = "";

// --- LOGIKA UPDATE DATA ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $goal_id = (int)($_POST['goal_id'] ?? 0);
    $amount  = (float)($_POST['amount'] ?? 0);

    if ($goal_id > 0 && $amount > 0) {
        $check = mysqli_query($conn, "SELECT id FROM goals WHERE id=$goal_id AND user_id=$userId");
        if (mysqli_num_rows($check) > 0) {
            $sql = "UPDATE goals SET current_amount = current_amount + ? WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "dii", $amount, $goal_id, $userId);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Berhasil menabung! Progress goal telah diperbarui.";
                $msg_type = "success";
            } else {
                $message = "Gagal update data: " . mysqli_error($conn);
                $msg_type = "danger";
            }
            mysqli_stmt_close($stmt);
        } else {
            $message = "Goal tidak ditemukan.";
            $msg_type = "danger";
        }
    } else {
        $message = "Pilih goal dan masukkan nominal yang valid.";
        $msg_type = "warning";
    }
}

// Ambil data Goals
$goals = [];
$sql = "SELECT id, title, target_amount, current_amount FROM goals WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) { $goals[] = $row; }
mysqli_stmt_close($stmt);

// Setup Header (Tanpa Navbar, pakai Back Button)
$pageTitle = "Input Tabungan - FinGoal";
require_once "includes/header.php";
?>

<style>
    /* Style Tombol Back Melayang */
    .back-btn img {
        width: 42px;
        height: 42px;
        cursor: pointer;
        padding: 6px;
        border-radius: 12px;
        background: rgba(255,255,255,0.08);
        backdrop-filter: blur(6px);
        position: fixed;
        top: 24px;
        left: 24px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.4);
        transition: 0.2s;
        z-index: 999;
    }
    .back-btn img:hover {
        transform: translateX(-4px);
        background: rgba(255,255,255,0.15);
    }

    /* Layout Tengah Vertikal */
    .main-wrapper-center {
        min-height: 85vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    /* --- PERBAIKAN: Placeholder Transparan --- */
    /* Membuat angka "0" menjadi samar */
    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.4) !important;
        opacity: 1;
    }
</style>

<a href="target.php" class="back-btn">
    <img src="assets/img/back.png" alt="Back"> 
</a>

<div class="container main-wrapper-center">
    <div class="col-lg-5 col-md-8">
        
        <div class="fg-card">
            <div class="text-center mb-4">
                <h4 class="fw-bold">Input Tabungan</h4>
                <p class="text-muted small">Pilih goal dan masukkan nominal uang.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $msg_type ?> alert-dismissible fade show small" role="alert">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="post" class="fg-form">
                <div class="mb-3">
                    <label class="form-label">Pilih Goal / Target</label>
                    <select name="goal_id" class="form-select" required>
                        <option value="" class="text-muted">-- Pilih goal yang ingin diisi --</option>
                        <?php foreach ($goals as $g): 
                            $sisa = max(0, $g['target_amount'] - $g['current_amount']);
                        ?>
                            <option value="<?= $g['id'] ?>">
                                <?= htmlspecialchars($g['title']) ?> 
                                (Kurang: Rp <?= number_format($sisa, 0, ',', '.') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label">Nominal Setoran</label>
                    
                    <div class="input-group">
                        <span class="input-group-text" style="background-color: #020617; border-color: #1f2933; color: #7070BB;">
                            Rp
                        </span>
                        <input type="number" name="amount" class="form-control" 
                               placeholder="0" min="1" required>
                    </div>

                    <div class="form-text text-white-50 small mt-1">
                        Masukan angka tanpa titik (contoh: untuk Seratus Ribu ketik <b>100000</b>).
                    </div>
                </div>

                <button type="submit" class="fg-btn-primary w-100 py-2">
                    Simpan Progress
                </button>
            </form>
        </div>

        <?php if (empty($goals)): ?>
            <div class="alert alert-info mt-3 text-center small">
                Anda belum memiliki Goal. <br>
                <a href="target.php" class="alert-link">Buat Goal baru</a> terlebih dahulu.
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once "includes/footer.php"; ?>