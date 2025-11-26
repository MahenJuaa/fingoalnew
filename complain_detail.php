<?php
// complains/complain_detail.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_user.php";

$userId = $_SESSION['user_id'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error  = "";
$success= "";

// Logika: User menyetujui solusi (Mark as Resolved)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_resolved'])) {
    $sql = "UPDATE complains 
            SET user_approved = 1, 
                status = CASE WHEN admin_approved = 1 THEN 'resolved' ELSE status END
            WHERE id = ? AND user_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $userId);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Terima kasih! Tiket ditandai sebagai selesai dari sisi Anda.";
        } else {
            $error = "Gagal mengupdate status.";
        }
        mysqli_stmt_close($stmt);
    }
}

// Ambil data complain
$sql = "SELECT * FROM complains WHERE id = ? AND user_id = ?";
$row = null;
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "ii", $id, $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if (!$row) {
    die("Tiket tidak ditemukan atau bukan milik Anda.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Detail Tiket - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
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
        
        .main-content-wrapper {
            min-height: 85vh;
            display: flex;
            justify-content: center;
            padding-top: 80px; 
            padding-bottom: 40px;
        }

        .chat-box {
            background: #020617;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #1f2933;
        }
        .chat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #7070BB;
            margin-bottom: 8px;
            font-weight: 600;
        }
    </style>
</head>

<body class="bg-main text-light">

    <a href="complain_list.php" class="back-btn">
        <img src="../assets/img/back.png" alt="Back"> 
    </a>

    <div class="container main-content-wrapper">
        <div class="col-lg-8">
            
            <div class="mb-4 text-center">
                <span class="badge bg-secondary mb-2 text-uppercase" style="font-size: 0.7rem;">
                    Status: <?= htmlspecialchars($row['status']) ?>
                </span>
                <h3 class="fw-bold"><?= htmlspecialchars($row['title']) ?></h3>
                
                <p class="text-white-50 small">
                    Dibuat pada: <?= date('d M Y, H:i', strtotime($row['created_at'])) ?>
                </p>
            </div>

            <div class="fg-card">
                
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mb-3 small"><?= $success ?></div>
                <?php endif; ?>

                <div class="chat-box">
                    <div class="chat-label text-info">Pesan Anda</div>
                    <p class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($row['message']) ?></p>
                </div>

                <?php if (!empty($row['admin_response'])): ?>
                    <div class="chat-box" style="border-color: #20e0ff;">
                        <div class="chat-label text-warning">Balasan Admin</div>
                        <p class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($row['admin_response']) ?></p>
                    </div>

                    <?php if ($row['status'] !== 'resolved' && $row['user_approved'] == 0): ?>
                        <div class="mt-4 pt-3 border-top border-secondary text-center">
                            <p class="small text-white-50 mb-2">Apakah jawaban admin sudah membantu?</p>
                            <form method="post">
                                <button type="submit" name="mark_resolved" class="btn btn-sm btn-outline-success px-4 rounded-pill">
                                    ✅ Ya, Masalah Selesai
                                </button>
                            </form>
                        </div>
                    <?php elseif ($row['user_approved'] == 1): ?>
                        <div class="mt-3 text-center text-success small">
                            <span class="fw-bold">✓</span> Anda telah menandai masalah ini selesai.
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="text-center py-4 text-white-50">
                        <small>Belum ada balasan dari admin. Mohon ditunggu.</small>
                    </div>
                <?php endif; ?>

            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>