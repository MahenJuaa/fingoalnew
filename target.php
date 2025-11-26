<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "config/koneksi.php";
require_once "includes/auth_user.php";

$userId = (int)$_SESSION['user_id'];

// --- HANDLE ADD GOAL ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $title    = trim($_POST['title'] ?? '');
    $target   = (float)($_POST['target_amount'] ?? 0);
    $deadline = $_POST['deadline'] ?: null;
    $priority = strtolower($_POST['priority'] ?? 'medium');

    if (!in_array($priority, ['low','medium','high'])) {
        $priority = 'medium';
    }

    if ($title && $target > 0) {
        $sql = "INSERT INTO goals (user_id, title, target_amount, current_amount, deadline, priority, created_at) VALUES (?, ?, ?, 0.00, ?, ?, NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isdss", $userId, $title, $target, $deadline, $priority);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: target.php");
    exit;
}

// --- HANDLE DELETE ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM goals WHERE id=$id AND user_id=$userId");
    header("Location: target.php");
    exit;
}

// --- FETCH DATA ---
$res = mysqli_query($conn, "SELECT * FROM goals WHERE user_id=$userId ORDER BY priority='high' DESC, created_at DESC");
$goals = [];
while ($row = mysqli_fetch_assoc($res)) { $goals[] = $row; }

$pageTitle = "Plan - FinGoal";
require_once "includes/header.php";
require_once "includes/navbar_user.php";
?>

<style>
    /* Placeholder Transparan */
    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.4) !important;
        opacity: 1;
    }

    /* Animasi Kartu Goal (Sama seperti Dashboard) */
    .goal-card-anim {
        transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
        cursor: default; /* Biar gak dikira link full card */
        border: 1px solid transparent;
    }
    .goal-card-anim:hover {
        transform: translateY(-5px);
        border-color: rgba(32, 224, 255, 0.3);
        box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        background-color: #151935;
    }

    /* Animasi Tombol Delete/Add saat hover */
    .btn-action-hover:hover {
        transform: scale(1.05);
    }
</style>

<div class="container mt-4 mb-5">
    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="fg-card">
                <h5 class="mb-3">Buat Goal Baru</h5>
                <p class="text-muted small mb-3">Tentukan target finansial impianmu.</p>
                
                <form method="post" class="fg-form">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Nama Goal</label>
                        <input type="text" name="title" class="form-control" 
                               placeholder="Contoh: Beli Laptop Gaming..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Target Nominal</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background-color: #020617; border-color: #1f2933; color: #7070BB;">Rp</span>
                            <input type="number" name="target_amount" class="form-control" 
                                   placeholder="0" min="1" required>
                        </div>
                        <div class="form-text text-white-50 small mt-1">
                            Ketik angka tanpa titik (contoh: <b>5000000</b>).
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deadline (Opsional)</label>
                        <input type="date" name="deadline" class="form-control">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Prioritas</label>
                        <select name="priority" class="form-select">
                            <option value="low">Low (Santai)</option>
                            <option value="medium" selected>Medium (Penting)</option>
                            <option value="high">High (Mendesak)</option>
                        </select>
                    </div>

                    <button type="submit" class="fg-btn-primary w-100">Simpan Goal</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="fg-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Daftar Impian</h5>
                    <small class="text-muted">Total: <?= count($goals) ?> goals</small>
                </div>
                
                <div class="row g-3">
                    <?php if (!$goals): ?>
                        <div class="col-12 text-center py-5 text-muted">
                            <img src="assets/img/fingoal.png" alt="Empty" height="50" class="mb-3 opacity-25" style="filter: grayscale(1);">
                            <p>Belum ada goal yang dibuat. Ayo mulai bermimpi!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($goals as $g):
                            // 1. Hitung Persentase
                            $percent = $g['target_amount'] > 0
                                ? min(100, round($g['current_amount'] / $g['target_amount'] * 100))
                                : 0;
                            
                            // 2. LOGIKA WARNA BERDASARKAN PERSEN (Bukan Prioritas Lagi)
                            // < 25% : Merah
                            // < 50% : Oranye
                            // < 75% : Biru Cyan
                            // >= 75%: Hijau
                            if ($percent < 25) {
                                $barColor = '#ff4b6a'; // Merah
                            } elseif ($percent < 50) {
                                $barColor = '#fb923c'; // Oranye
                            } elseif ($percent < 75) {
                                $barColor = '#20e0ff'; // Cyan
                            } else {
                                $barColor = '#22c55e'; // Hijau Sukses
                            }
                            
                            // Format Rupiah
                            $currRp = number_format($g['current_amount'], 0, ',', '.');
                            $targRp = number_format($g['target_amount'], 0, ',', '.');
                            
                            // Badge Prioritas (Tetap ada sebagai label)
                            $badgeClass = 'badge-priority-medium';
                            if ($g['priority'] === 'high') $badgeClass = 'badge-priority-high';
                            if ($g['priority'] === 'low')  $badgeClass = 'badge-priority-low';
                        ?>
                        <div class="col-md-6">
                            <div class="fg-card-soft h-100 d-flex flex-column justify-content-between position-relative overflow-hidden goal-card-anim">
                                
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="fw-bold text-white text-truncate pe-2" style="font-size: 1.05rem;">
                                            <?= htmlspecialchars($g['title']) ?>
                                        </div>
                                        <span class="badge <?= $badgeClass ?> text-uppercase" style="font-size:.65rem;">
                                            <?= strtoupper($g['priority']) ?>
                                        </span>
                                    </div>

                                    <div class="d-flex justify-content-between text-muted small mb-1">
                                        <span>Terkumpul</span>
                                        <span class="text-light">Rp <?= $currRp ?></span>
                                    </div>
                                    
                                    <div class="fg-progress mb-1" style="height: 8px; background: rgba(255,255,255,0.1);">
                                        <div class="fg-progress-bar" style="width: <?= $percent ?>%; background: <?= $barColor ?>;"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between small mb-3">
                                        <span style="color: <?= $barColor ?>; font-weight: bold;"><?= $percent ?>%</span>
                                        <span class="text-muted">Target: Rp <?= $targRp ?></span>
                                    </div>

                                    <?php if($g['deadline']): ?>
                                        <div class="small text-white-50">
                                            <i class="me-1">📅</i> Deadline: <?= date('d M Y', strtotime($g['deadline'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-3 text-end pt-3 border-top border-secondary border-opacity-25">
                                    <a href="payment.php" class="btn btn-sm btn-outline-info me-1 btn-action-hover" style="font-size: 0.75rem;">+ Isi Tabungan</a>
                                    <a href="?delete=<?= $g['id'] ?>" 
                                       data-confirm="Yakin ingin menghapus goal ini? Riwayat tabungan akan hilang." 
                                       class="btn btn-sm btn-outline-danger btn-action-hover" style="font-size: 0.75rem;">Hapus</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>