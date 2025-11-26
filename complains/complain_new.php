<?php
// complains/complain_new.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_user.php";

$user_id   = (int)$_SESSION['user_id'];
$error     = "";

// Logika Simpan Data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($title === '' || $message === '') {
        $error = "Judul dan pesan wajib diisi.";
    } else {
        $sql = "INSERT INTO complains (user_id, title, message, status, created_at)
                VALUES (?, ?, ?, 'open', NOW())";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iss", $user_id, $title, $message);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: complain_list.php");
                exit;
            } else {
                $error = "Gagal mengirim: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Buat Tiket Baru - FinGoal</title>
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
            padding: 20px;
        }
        /* Style Input Form Gelap */
        .form-control {
            background-color: #020617 !important;
            border-color: #1f2933 !important;
            color: #fff !important; /* Warna teks ketikan user (Putih Terang) */
        }
        .form-control:focus {
            border-color: #20e0ff !important;
            box-shadow: 0 0 0 0.2rem rgba(32, 224, 255, 0.25) !important;
        }

        /* --- PERBAIKAN: Warna Placeholder --- */
        /* Membuat teks "Contoh:..." menjadi putih transparan agar terlihat beda */
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.4) !important;
            opacity: 1; /* Fix untuk Firefox */
        }
    </style>
</head>

<body class="bg-main text-light">

    <a href="complain_list.php" class="back-btn">
        <img src="../assets/img/back.png" alt="Back"> 
    </a>

    <div class="container main-content-wrapper">
        <div class="col-lg-6 col-md-8">
            
            <div class="text-center mb-4">
                <h3 class="fw-bold">Buat Laporan Baru</h3>
                <p class="text-muted small">Jelaskan kendala atau pertanyaan Anda.</p>
            </div>

            <div class="fg-card">
                
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mb-3 small"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" class="fg-form">
                    <div class="mb-3">
                        <label class="form-label">Judul / Topik</label>
                        <input type="text" name="title" class="form-control" 
                               placeholder="Contoh: Fitur Cashflow Error" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Detail Pesan</label>
                        <textarea name="message" rows="6" class="form-control" 
                                  placeholder="Ceritakan detail masalah Anda disini..." required></textarea>
                    </div>
                    
                    <button class="fg-btn-primary w-100 py-2">
                        Kirim Laporan
                    </button>
                </form>

            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>