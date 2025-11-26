<?php
// admin/complain_detail.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_admin.php";

// Pastikan ID valid
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = "";
$success = "";

// 1. Logika Update oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = trim($_POST['admin_response'] ?? '');
    $status   = $_POST['status'] ?? 'open';
    $approve  = isset($_POST['admin_approved']) ? 1 : 0;

    // Logika Status Otomatis
    $sql = "UPDATE complains 
            SET admin_response = ?, 
                admin_approved = ?, 
                status = CASE 
                    WHEN user_approved = 1 AND ? = 1 THEN 'resolved'
                    ELSE ?
                END
            WHERE id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "siisi", $response, $approve, $approve, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Tanggapan berhasil disimpan.";
        } else {
            $error = "Gagal menyimpan: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. Ambil Data Tiket + Info User
$sql = "SELECT c.*, u.name AS user_name, u.email 
        FROM complains c 
        JOIN users u ON c.user_id = u.id
        WHERE c.id = ?";
$row = null;
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if (!$row) {
    echo "<script>alert('Tiket tidak ditemukan'); window.location='complain_list.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Detail Tiket - FinGoal Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        /* Tombol Back Melayang */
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

        /* Layout Tengah */
        .main-content-wrapper {
            min-height: 85vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        /* Style Chat Bubble */
        .chat-box {
            background: #111936;
            border: 1px solid #1f2933;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .chat-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .user-info-badge {
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            padding: 10px 15px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        /* Placeholder Transparan */
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.4) !important;
            opacity: 1;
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
                <div class="mb-2">
                    <span class="badge bg-secondary text-uppercase"><?= $row['status'] ?></span>
                    <span class="text-muted small ms-2"><?= date('d M Y, H:i', strtotime($row['created_at'])) ?></span>
                </div>
                <h4 class="fw-bold">Tiket #<?= $row['id'] ?></h4>
            </div>

            <div class="fg-card">
                
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mb-4 small"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mb-4 small"><?= $error ?></div>
                <?php endif; ?>

                <div class="user-info-badge border border-secondary border-opacity-25 w-100">
                    <div class="fg-avatar" style="width: 38px; height: 38px; font-size: 0.9rem;">
                        <?= strtoupper(substr($row['user_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div class="fw-bold text-white"><?= htmlspecialchars($row['user_name']) ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($row['email']) ?></div>
                    </div>
                </div>

                <h5 class="fw-bold text-white mb-3"><?= htmlspecialchars($row['title']) ?></h5>

                <div class="chat-box">
                    <div class="chat-label text-info">Pesan Pengguna</div>
                    <p class="mb-0 text-light opacity-75" style="white-space: pre-wrap;"><?= htmlspecialchars($row['message']) ?></p>
                </div>

                <hr class="border-secondary border-opacity-25 my-4">

                <form method="post" class="fg-form">
                    <div class="mb-3">
                        <label class="form-label text-warning">Balasan Admin</label>
                        <textarea name="admin_response" rows="6" class="form-control" 
                                  placeholder="Tulis solusi atau jawaban Anda disini..."><?= htmlspecialchars($row['admin_response'] ?? '') ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Update Status</label>
                            <select name="status" class="form-select">
                                <option value="open" <?= $row['status']=='open'?'selected':'' ?>>Open (Menunggu)</option>
                                <option value="in_progress" <?= $row['status']=='in_progress'?'selected':'' ?>>In Progress (Sedang Proses)</option>
                                <option value="resolved" <?= $row['status']=='resolved'?'selected':'' ?>>Resolved (Selesai)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-check mb-4 p-3 rounded bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="admin_approved" id="admin_approved" 
                               value="1" <?= $row['admin_approved'] ? 'checked' : '' ?>>
                        <label class="form-check-label text-white-50 small pt-1" for="admin_approved">
                            Tandai bahwa saya (Admin) menganggap masalah ini sudah selesai.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-info w-100 fw-bold text-dark">
                        Simpan Tanggapan & Status
                    </button>
                </form>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>