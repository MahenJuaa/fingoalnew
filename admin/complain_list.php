<?php
// admin/complain_list.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_admin.php";

// Ambil data complain + join user
$rows = [];
// Sorting: Status 'open' paling atas, lalu 'in_progress', lalu 'resolved'. Kemudian berdasarkan tanggal terbaru.
$sql = "SELECT c.*, u.name AS user_name, u.email 
        FROM complains c 
        JOIN users u ON c.user_id = u.id
        ORDER BY FIELD(c.status, 'open', 'in_progress', 'resolved'), c.created_at DESC";

$res = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Daftar Tiket - FinGoal Admin</title>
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
            <div class="col-12">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold mb-1">Pusat Bantuan</h3>
                        <p class="text-muted small mb-0">Daftar keluhan dan pertanyaan masuk dari pengguna.</p>
                    </div>
                    <span class="badge bg-warning text-dark">Total: <?= count($rows) ?> Tiket</span>
                </div>

                <div class="fg-card">
                    <?php if (empty($rows)): ?>
                        <div class="text-center py-5 text-muted">
                            <h5 class="fw-normal">Belum ada tiket complain.</h5>
                            <p class="small">Semua aman terkendali.</p>
                        </div>
                    <?php else: ?>
                        
                        <div class="table-responsive">
                            <table class="table table-dark table-striped align-middle fg-table mb-0">
                                <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>User</th>
                                    <th>Judul Masalah</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <td class="small text-muted text-nowrap">
                                            <?= date('d M, H:i', strtotime($r['created_at'])) ?>
                                        </td>
                                        
                                        <td>
                                            <div class="fw-bold text-white"><?= htmlspecialchars($r['user_name']) ?></div>
                                            <div class="small text-muted" style="font-size: 0.75rem;">
                                                <?= htmlspecialchars($r['email']) ?>
                                            </div>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($r['title']) ?>
                                        </td>

                                        <td>
                                            <?php if ($r['status'] === 'open'): ?>
                                                <span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-25 px-3 py-2">
                                                    OPEN
                                                </span>
                                            <?php elseif ($r['status'] === 'in_progress'): ?>
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">
                                                    PROSES
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                                    SELESAI
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-end">
                                            <a href="complain_detail.php?id=<?= $r['id'] ?>" 
                                               class="btn btn-sm btn-outline-light rounded-pill px-3">
                                                Lihat Detail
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