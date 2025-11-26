<?php
// admin/dashboard.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_admin.php";

$admin_name = $_SESSION['name'] ?? 'Admin';

// Hitung Statistik
$total_users = 0; $total_goals = 0; $complain_open = 0; $complain_all = 0;

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='user'");
if ($row = mysqli_fetch_assoc($res)) $total_users = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM goals");
if ($row = mysqli_fetch_assoc($res)) $total_goals = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM complains");
if ($row = mysqli_fetch_assoc($res)) $complain_all = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM complains WHERE status='open'");
if ($row = mysqli_fetch_assoc($res)) $complain_open = $row['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body class="bg-main text-light">

    <?php require_once "../includes/navbar_admin.php"; ?>

    <div class="container mt-4 mb-5">
        <div class="row">
            
            <div class="col-12 mb-4">
                <h3 class="fw-bold">Dashboard Overview</h3>
                <p class="text-muted small">Selamat datang kembali, Administrator.</p>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="fg-card h-100 position-relative overflow-hidden border-0 hover-effect" 
                     style="background: linear-gradient(135deg, #0b1026 0%, #151935 100%); border: 1px solid #1f2933;">
                    <div class="p-3">
                        <h2 class="fw-bold text-info mb-0"><?= $total_users ?></h2>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Pengguna Aktif</small>
                    </div>
                    <div class="position-absolute bottom-0 end-0 p-3 opacity-25 text-info" style="font-size: 2rem;">
                        👥
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="fg-card h-100 position-relative overflow-hidden border-0 hover-effect" 
                     style="background: linear-gradient(135deg, #0b1026 0%, #151935 100%); border: 1px solid #1f2933;">
                    <div class="p-3">
                        <h2 class="fw-bold text-success mb-0"><?= $total_goals ?></h2>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Total Goals</small>
                    </div>
                    <div class="position-absolute bottom-0 end-0 p-3 opacity-25 text-success" style="font-size: 2rem;">
                        🎯
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="fg-card h-100 position-relative overflow-hidden border-0 hover-effect" 
                     style="background: linear-gradient(135deg, #0b1026 0%, #3e1a23 100%); border: 1px solid #5c1828;">
                    <div class="p-3">
                        <h2 class="fw-bold text-danger mb-0"><?= $complain_open ?></h2>
                        <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Tiket Pending</small>
                    </div>
                    <div class="position-absolute bottom-0 end-0 p-3 opacity-50 text-danger" style="font-size: 2rem;">
                        🔥
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="fg-card h-100 position-relative overflow-hidden border-0 hover-effect" 
                     style="background: linear-gradient(135deg, #0b1026 0%, #151935 100%); border: 1px solid #1f2933;">
                    <div class="p-3">
                        <h2 class="fw-bold text-white mb-0"><?= $complain_all ?></h2>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 1px;">Total Laporan</small>
                    </div>
                    <div class="position-absolute bottom-0 end-0 p-3 opacity-25 text-white" style="font-size: 2rem;">
                        📩
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <h5 class="mb-3 border-bottom border-secondary border-opacity-25 pb-2">Manajemen Cepat</h5>
            </div>
            
            <div class="col-md-6 mb-3">
                <a href="users.php" class="text-decoration-none">
                    <div class="fg-card-soft d-flex align-items-center justify-content-between p-4 hover-effect">
                        <div>
                            <h5 class="fw-bold text-white mb-1">Kelola Pengguna</h5>
                            <p class="text-muted small mb-0">Lihat daftar user terdaftar.</p>
                        </div>
                        <span class="btn btn-outline-info rounded-pill">Buka &rarr;</span>
                    </div>
                </a>
            </div>

            <div class="col-md-6 mb-3">
                <a href="complain_list.php" class="text-decoration-none">
                    <div class="fg-card-soft d-flex align-items-center justify-content-between p-4 hover-effect">
                        <div>
                            <h5 class="fw-bold text-white mb-1">Pusat Bantuan</h5>
                            <p class="text-muted small mb-0">Balas keluhan user (<?= $complain_open ?> pending).</p>
                        </div>
                        <span class="btn btn-outline-warning rounded-pill">Proses &rarr;</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    
    <style>
        /* Efek Hover (Zoom In + Brightness) */
        .hover-effect {
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            cursor: pointer;
        }
        .hover-effect:hover {
            transform: translateY(-5px) scale(1.02); /* Naik & Zoom dikit */
            box-shadow: 0 10px 20px rgba(0,0,0,0.4);
            z-index: 10; /* Agar di atas elemen lain */
            filter: brightness(1.1); /* Sedikit lebih terang */
        }
    </style>
</body>
</html>