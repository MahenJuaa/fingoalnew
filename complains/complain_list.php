<?php
// complains/complain_list.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_user.php"; 

$userId = $_SESSION['user_id'];

// Ambil data complain
$rows = [];
$sql = "SELECT * FROM complains WHERE user_id = ? ORDER BY created_at DESC";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Riwayat Bantuan - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        /* CSS Khusus Tombol Back Melayang */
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
        .main-content-wrapper {
            min-height: 85vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-top: 60px;
            padding-bottom: 40px;
        }
    </style>
</head>

<body class="bg-main text-light">

    <a href="../dashboard.php" class="back-btn">
        <img src="../assets/img/back.png" alt="Back"> 
    </a>

    <div class="container main-content-wrapper">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-8">
                
                <div class="d-flex justify-content-between align-items-center mb-4 px-2">
                    <div>
                        <h3 class="fw-bold mb-1">Pusat Bantuan</h3>
                        <p class="text-muted small mb-0">Riwayat keluhan dan pertanyaan Anda.</p>
                    </div>
                    <a href="complain_new.php" class="fg-btn-primary text-decoration-none small px-4 py-2">
                        + Tulis Pesan
                    </a>
                </div>

                <div class="fg-card">
                    <?php if (empty($rows)): ?>
                        <div class="text-center py-5">
                            <img src="../assets/img/fingoal.png" alt="Empty" height="50" class="mb-3 opacity-25" style="filter: grayscale(1);">
                            <h6 class="text-muted fw-normal">Belum ada riwayat tiket.</h6>
                            <p class="small text-muted mb-4">Jika ada kendala, silakan buat tiket baru.</p>
                            <a href="complain_new.php" class="btn btn-sm btn-outline-info">Buat Tiket Sekarang</a>
                        </div>
                    <?php else: ?>
                        
                        <div class="table-responsive">
                            <table class="table table-dark table-striped align-middle fg-table mb-0">
                                <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Topik</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td class="text-muted small text-nowrap">
                                            <?= date('d M, H:i', strtotime($r['created_at'])) ?>
                                        </td>

                                        <td>
                                            <div class="fw-bold text-light"><?= htmlspecialchars($r['title']) ?></div>
                                            <div class="small text-muted text-truncate" style="max-width: 200px;">
                                                <?= htmlspecialchars($r['message']) ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?php if ($r['status'] === 'open'): ?>
                                                <span class="badge bg-warning text-dark" style="font-size: 0.7rem;">Menunggu</span>
                                            <?php elseif ($r['status'] === 'in_progress'): ?>
                                                <span class="badge bg-info text-dark" style="font-size: 0.7rem;">Proses</span>
                                            <?php else: ?>
                                                <span class="badge bg-success" style="font-size: 0.7rem;">Selesai</span>
                                            <?php endif; ?>

                                            <?php if (!empty($r['admin_response']) && $r['status'] !== 'resolved'): ?>
                                                <span class="badge border border-info text-info ms-1" style="font-size: 0.65rem;">Dibalas</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-end">
                                            <a href="complain_detail.php?id=<?= $r['id'] ?>" 
                                               class="btn btn-sm btn-outline-light rounded-pill px-3">
                                                Buka
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>