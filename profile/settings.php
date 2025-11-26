<?php
// profile/settings.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_user.php";

$userId = (int)$_SESSION['user_id'];
$success = "";
$error   = "";

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$name  = $_SESSION['name'] ?? '';
$email = "";

// 1. Ambil data user
$sql = "SELECT email, name FROM users WHERE id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $email = $row['email'];
        $name  = $row['name']; 
    }
    mysqli_stmt_close($stmt);
}

// 2. Handle Update Profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name  = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');

    if ($new_name === '' || $new_email === '') {
        $error = "Nama dan email wajib diisi.";
    } else {
        $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssi", $new_name, $new_email, $userId);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Profil berhasil diperbarui.";
                $_SESSION['name'] = $new_name; 
                $name  = $new_name;
                $email = $new_email;
            } else {
                $error = "Gagal update (Mungkin email sudah dipakai).";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// 3. Handle Ganti Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $kon = $_POST['confirm_password'] ?? '';

    if ($old === '' || $new === '' || $kon === '') {
        $error = "Semua kolom password wajib diisi.";
    } elseif ($new !== $kon) {
        $error = "Konfirmasi password baru tidak cocok.";
    } else {
        $sql = "SELECT password FROM users WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                if (!password_verify($old, $row['password'])) {
                    $error = "Password lama salah.";
                } else {
                    $hashed = password_hash($new, PASSWORD_BCRYPT);
                    $sql2 = "UPDATE users SET password = ? WHERE id = ?";
                    if ($stmt2 = mysqli_prepare($conn, $sql2)) {
                        mysqli_stmt_bind_param($stmt2, "si", $hashed, $userId);
                        if (mysqli_stmt_execute($stmt2)) {
                            $success = "Password berhasil diubah.";
                        } else {
                            $error = "Gagal mengubah password.";
                        }
                        mysqli_stmt_close($stmt2);
                    }
                }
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
    <title>Pengaturan Akun - FinGoal</title>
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
        /* Style Input Form Gelap */
        .form-control {
            background-color: #020617 !important;
            border-color: #1f2933 !important;
            color: #fff !important;
        }
        .form-control:focus {
            border-color: #20e0ff !important;
            box-shadow: 0 0 0 0.2rem rgba(32, 224, 255, 0.25) !important;
        }
        .main-wrapper-padded {
            padding-top: 80px;
            padding-bottom: 40px;
        }
    </style>
</head>

<body class="bg-main text-light">

    <a href="../dashboard.php" class="back-btn">
        <img src="../assets/img/back.png" alt="Back"> 
    </a>

    <div class="container main-wrapper-padded">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                
                <h4 class="fw-bold mb-4 text-center">Pengaturan Akun</h4>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mb-4"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mb-4"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    
                    <div class="col-md-6">
                        <div class="fg-card h-100">
                            <div class="d-flex align-items-center mb-3">
                                <div class="fg-avatar me-3" style="width: 40px; height: 40px; font-size: 1.2rem;">
                                    <?= strtoupper(substr($name, 0, 1)) ?>
                                </div>
                                <div>
                                    <h5 class="mb-0">Profil Saya</h5>
                                    <small class="text-muted">Ubah identitas akun</small>
                                </div>
                            </div>
                            
                            <form method="post" class="fg-form mt-3">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap</label>
                                    <input type="text" name="name" class="form-control" 
                                           value="<?= htmlspecialchars($name) ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control"
                                           value="<?= htmlspecialchars($email) ?>" required>
                                </div>
                                <button class="fg-btn-primary w-100 py-2">Simpan Perubahan</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="fg-card h-100">
                            <h5 class="mb-1">Keamanan</h5>
                            <p class="text-muted small mb-3">Update password secara berkala.</p>

                            <form method="post" class="fg-form">
                                <input type="hidden" name="change_password" value="1">
                                <div class="mb-3">
                                    <label class="form-label">Password Lama</label>
                                    <input type="password" name="old_password" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password Baru</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Ulangi Password Baru</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                <button class="btn btn-outline-info w-100 py-2 fw-bold">Ubah Password</button>
                            </form>
                        </div>
                    </div>

                    <div class="col-12 mt-2">
                        <div class="fg-card-soft d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-white mb-0">Keluar dari Aplikasi</h6>
                                <small class="text-muted">Sesi Anda akan diakhiri.</small>
                            </div>
                            <a href="logout.php" class="btn btn-danger px-4" onclick="return confirm('Yakin ingin logout?');">
                                Logout
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>