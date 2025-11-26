<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "config/koneksi.php";
require_once "includes/auth_user.php";

$userId = (int)$_SESSION['user_id'];
$message = "";
$msg_type = "";

// --- LOGIKA PHP (Sama seperti sebelumnya) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $title = trim($_POST['title'] ?? '');
    $date  = $_POST['reminder_date'] ?? '';
    $today = date('Y-m-d');

    if ($title === '' || $date === '') {
        $message = "Judul dan Tanggal wajib diisi."; $msg_type = "danger";
    } elseif ($date < $today) {
        $message = "Gagal: Tidak bisa memilih tanggal yang sudah lewat."; $msg_type = "danger";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO reminders(user_id, title, reminder_date, status, created_at) VALUES(?,?,?,'pending',NOW())");
        mysqli_stmt_bind_param($stmt, "iss", $userId, $title, $date);
        if (mysqli_stmt_execute($stmt)) { header("Location: reminder.php"); exit; }
        else { $message = "Gagal menyimpan data."; $msg_type = "danger"; }
        mysqli_stmt_close($stmt);
    }
}
if (isset($_GET['done'])) {
    $id = (int)$_GET['done'];
    mysqli_query($conn, "UPDATE reminders SET status='done' WHERE id=$id AND user_id=$userId");
    header("Location: reminder.php"); exit;
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM reminders WHERE id=$id AND user_id=$userId");
    header("Location: reminder.php"); exit;
}

// Ambil Data
$res = mysqli_query($conn, "SELECT * FROM reminders WHERE user_id=$userId ORDER BY status ASC, reminder_date ASC");
$items = [];
$todayCount = 0;
$todayDate = date('Y-m-d');

while ($row = mysqli_fetch_assoc($res)) { 
    $items[] = $row;
    if ($row['reminder_date'] == $todayDate && $row['status'] == 'pending') {
        $todayCount++;
    }
}

$pageTitle = "Reminder - FinGoal";
require_once "includes/header.php";
require_once "includes/navbar_user.php";
?>

<style>
    /* Placeholder Transparan */
    .form-control::placeholder { color: rgba(255, 255, 255, 0.4) !important; opacity: 1; }

    /* --- ANIMASI LIST REMINDER --- */
    .reminder-item-anim {
        transition: all 0.2s ease;
        border-left: 3px solid transparent; /* Border rahasia */
    }
    .reminder-item-anim:hover {
        transform: translateX(5px); /* Geser kanan dikit */
        background-color: rgba(32, 224, 255, 0.08) !important; /* Highlight Cyan tipis */
        border-left-color: #20e0ff; /* Border kiri nyala */
    }

    /* --- ANIMASI TOMBOL AKSI --- */
    .btn-anim {
        transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .btn-anim:hover {
        transform: scale(1.15); /* Membesar saat di-hover */
    }
</style>

<div class="container mt-4 mb-5">
    
    <?php if ($todayCount > 0): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4 shadow-sm border-0" role="alert" style="background: #fff3cd; color: #664d03;">
            <span style="font-size: 1.5rem; margin-right: 15px;">🔔</span>
            <div>
                <strong>Halo! Kamu punya <?= $todayCount ?> pengingat hari ini.</strong>
                <br><span class="small">Jangan lupa diselesaikan ya!</span>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="fg-card">
                <h5 class="mb-3">Tambah Reminder</h5>
                <p class="text-muted small mb-3">Buat pengingat tagihan atau jadwal menabung.</p>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $msg_type ?> py-2 small mb-3"><?= htmlspecialchars($message) ?></div>
                <?php endif; ?>

                <form method="post" class="fg-form">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Judul / Kegiatan</label>
                        <input type="text" name="title" class="form-control" 
                               placeholder="Contoh: Bayar cicilan, nabung HP..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Jatuh Tempo</label>
                        <input type="date" name="reminder_date" class="form-control" 
                               min="<?= date('Y-m-d') ?>" required>
                        <div class="form-text text-white-50 small mt-1">*Hanya bisa memilih hari ini atau masa depan.</div>
                    </div>
                    <button class="fg-btn-primary w-100">Simpan Pengingat</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="fg-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Daftar Reminder</h5>
                    <small class="text-muted">Total: <?= count($items) ?></small>
                </div>
                
                <?php if (!$items): ?>
                    <div class="text-center py-5 text-muted">
                        <img src="assets/img/fingoal.png" alt="Empty" height="50" class="mb-3 opacity-25" style="filter: grayscale(1);">
                        <p>Belum ada reminder aktif.</p>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($items as $it): 
                            $isDone = $it['status'] === 'done';
                            $dateFmt = date('d M Y', strtotime($it['reminder_date']));
                            $isOverdue = ($it['reminder_date'] < date('Y-m-d')) && !$isDone;
                            $isToday = ($it['reminder_date'] == date('Y-m-d')) && !$isDone;
                            
                            $dateColor = 'text-info';
                            if ($isOverdue) $dateColor = 'text-danger fw-bold';
                            if ($isToday) $dateColor = 'text-warning fw-bold';
                            if ($isDone) $dateColor = 'text-muted';
                        ?>
                            <li class="list-group-item bg-transparent text-light d-flex justify-content-between align-items-center py-3 border-bottom border-secondary reminder-item-anim">
                                <div>
                                    <div class="<?= $isDone ? 'text-decoration-line-through text-muted' : 'fw-bold' ?>">
                                        <?= htmlspecialchars($it['title']) ?>
                                    </div>
                                    <small class="<?= $dateColor ?>">
                                        <span class="me-2">📅 <?= $dateFmt ?></span>
                                        <?php if ($isOverdue): ?>(Terlewat!)<?php endif; ?>
                                        <?php if ($isToday): ?>(HARI INI!)<?php endif; ?>
                                    </small>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <?php if (!$isDone): ?>
                                        <a href="?done=<?= $it['id'] ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 btn-anim">
                                            ✓ Selesai
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-success rounded-pill">Selesai</span>
                                        <a href="?delete=<?= $it['id'] ?>" class="btn btn-sm btn-outline-danger btn-anim" 
                                           style="padding: 2px 8px;" title="Hapus">×</a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require_once "includes/footer.php"; ?>