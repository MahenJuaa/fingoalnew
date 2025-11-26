<?php
// admin/users.php
session_start();
require_once "../config/koneksi.php";
require_once "../includes/auth_admin.php";

// Ambil data users
$rows = [];
$res = mysqli_query($conn, "SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
while ($row = mysqli_fetch_assoc($res)) {
    $rows[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Kelola Pengguna - FinGoal Admin</title>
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
                        <h3 class="fw-bold mb-1">Manajemen Pengguna</h3>
                        <p class="text-muted small mb-0">Daftar semua akun yang terdaftar di sistem.</p>
                    </div>
                    <span class="badge bg-info text-dark">Total: <?= count($rows) ?> User</span>
                </div>

                <div class="fg-card">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped align-middle fg-table mb-0">
                            <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Bergabung</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $no=1; foreach ($rows as $r): ?>
                                <tr>
                                    <td class="text-center" width="50"><?= $no++ ?></td>
                                    
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="fg-avatar me-2" style="width: 32px; height: 32px; font-size: 0.8rem; background: rgba(255,255,255,0.1);">
                                                <?= strtoupper(substr($r['name'], 0, 1)) ?>
                                            </div>
                                            <span class="fw-bold"><?= htmlspecialchars($r['name']) ?></span>
                                        </div>
                                    </td>
                                    
                                    <td class="text-muted"><?= htmlspecialchars($r['email']) ?></td>
                                    
                                    <td>
                                        <?php if ($r['role'] === 'admin'): ?>
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                                ADMIN
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                                USER
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td class="small text-muted">
                                        <?= date('d M Y, H:i', strtotime($r['created_at'])) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>