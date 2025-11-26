<?php
// dashboard.php
session_start();
require_once "config/koneksi.php";
require_once "includes/auth_user.php";

$userId = $_SESSION['user_id'];
$userName = $_SESSION['name'];

// 1. Logika Sapaan
date_default_timezone_set('Asia/Jakarta');
$jam = date('H');
$sapaan = ($jam >= 5 && $jam < 11) ? "Selamat Pagi" : 
          (($jam >= 11 && $jam < 15) ? "Selamat Siang" : 
          (($jam >= 15 && $jam < 18) ? "Selamat Sore" : "Selamat Malam"));

// 2. Hitung Saldo
$sqlSummary = "SELECT 
    SUM(CASE WHEN jenis='income' THEN nominal ELSE 0 END) as total_in,
    SUM(CASE WHEN jenis='outcome' THEN nominal ELSE 0 END) as total_out
    FROM cashflow WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sqlSummary);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$saldo = ($summary['total_in'] ?? 0) - ($summary['total_out'] ?? 0);

// 3. Ambil Goals
$goals = [];
$sqlGoals = "SELECT * FROM goals WHERE user_id = ? ORDER BY priority='high' DESC, created_at DESC LIMIT 3";
$stmt = mysqli_prepare($conn, $sqlGoals);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$resGoals = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($resGoals)) { $goals[] = $row; }

// 4. Transaksi Terakhir
$recentTx = [];
$sqlRecent = "SELECT * FROM cashflow WHERE user_id = ? ORDER BY tanggal DESC, id DESC LIMIT 5";
$stmt = mysqli_prepare($conn, $sqlRecent);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$resRecent = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($resRecent)) { $recentTx[] = $row; }

// 5. (BARU) Ambil Reminder Pending Terdekat
$reminders = [];
$sqlRem = "SELECT * FROM reminders WHERE user_id = ? AND status = 'pending' ORDER BY reminder_date ASC LIMIT 3";
$stmt = mysqli_prepare($conn, $sqlRem);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$resRem = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($resRem)) { $reminders[] = $row; }

// UI Setup
$pageTitle = "Dashboard - FinGoal";
require_once "includes/header.php";
require_once "includes/navbar_user.php";
?>

<style>
    /* --- ANIMASI WALLET --- */
    .wallet-card {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 24px; padding: 24px; position: relative; overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3); transition: transform 0.3s ease;
    }
    .wallet-card:hover { transform: scale(1.01); }
    .wallet-card::before {
        content: ''; position: absolute; top: -50px; right: -50px; width: 150px; height: 150px;
        background: radial-gradient(circle, rgba(32, 224, 255, 0.2) 0%, rgba(0,0,0,0) 70%); border-radius: 50%;
    }

    /* --- ANIMASI MENU CEPAT --- */
    .action-card {
        display: block; text-decoration: none;
        background: rgba(11, 16, 38, 0.6);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 16px; padding: 16px; text-align: center;
        transition: all 0.2s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    .action-card:hover {
        background: rgba(32, 224, 255, 0.1); transform: translateY(-5px);
        border-color: rgba(32, 224, 255, 0.4); box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    }
    .action-icon { font-size: 1.8rem; margin-bottom: 8px; display: inline-block; transition: transform 0.2s; }
    .action-card:hover .action-icon { transform: scale(1.2) rotate(5deg); }
    .action-label { font-size: 0.75rem; color: #aab2c8; font-weight: 500; line-height: 1.3; }
    .action-card:hover .action-label { color: #fff; }

    /* --- ANIMASI LAINNYA --- */
    .goal-card-anim {
        transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        cursor: pointer; border: 1px solid transparent;
    }
    .goal-card-anim:hover {
        transform: translateY(-5px); border-color: rgba(32, 224, 255, 0.3);
        box-shadow: 0 10px 20px rgba(0,0,0,0.2); background-color: #151935;
    }
    .tx-row-anim { transition: background-color 0.2s ease; }
    .tx-row-anim:hover { background-color: rgba(255, 255, 255, 0.05); }
    .help-card-anim { transition: transform 0.2s ease, box-shadow 0.2s ease; }
    .help-card-anim:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(13, 202, 240, 0.2); }
</style>

<div class="container mt-4 mb-5">
    <div class="row g-4">
        
        <div class="col-lg-8">
            
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h5 class="text-muted fw-normal mb-1"><?= $sapaan ?>,</h5>
                    <h2 class="fw-bold mb-0"><?= htmlspecialchars($userName) ?> 👋</h2>
                </div>
                <div class="text-end d-none d-md-block">
                    <small class="text-muted"><?= date('l, d F Y') ?></small>
                </div>
            </div>

            <div class="wallet-card mb-4">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <small class="text-white-50 text-uppercase letter-spacing-1">Total Saldo</small>
                        <h1 class="fw-bold text-white mt-1 mb-0">
                            Rp <?= number_format($saldo, 0, ',', '.') ?>
                        </h1>
                    </div>
                    <img src="assets/img/fingoal.png" height="30" class="opacity-50">
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-success bg-opacity-25 p-1 rounded-circle text-success">↓</div>
                            <div>
                                <small class="d-block text-white-50" style="font-size: 0.7rem;">Pemasukan</small>
                                <span class="fw-bold text-success small">Rp <?= number_format($summary['total_in'],0,',','.') ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-danger bg-opacity-25 p-1 rounded-circle text-danger">↑</div>
                            <div>
                                <small class="d-block text-white-50" style="font-size: 0.7rem;">Pengeluaran</small>
                                <span class="fw-bold text-danger small">Rp <?= number_format($summary['total_out'],0,',','.') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Goal Plan</h5>
                    <a href="target.php" class="text-decoration-none text-info small">Lihat Semua &rarr;</a>
                </div>

                <div class="row g-3">
                    <?php if (empty($goals)): ?>
                        <div class="col-12">
                            <div class="fg-card-soft text-center py-4">
                                <p class="text-muted small mb-2">Belum ada goal yang dibuat.</p>
                                <a href="target.php" class="btn btn-sm btn-outline-info">Buat Goal Sekarang</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($goals as $g): 
                            // Logika Warna Progress Bar (Konsisten dengan target.php)
                            $percent = $g['target_amount'] > 0 ? min(100, round($g['current_amount'] / $g['target_amount'] * 100)) : 0;
                            if ($percent < 25) { $barColor = '#ff4b6a'; }      // Merah
                            elseif ($percent < 50) { $barColor = '#fb923c'; }  // Oranye
                            elseif ($percent < 75) { $barColor = '#20e0ff'; }  // Cyan
                            else { $barColor = '#22c55e'; }                    // Hijau
                        ?>
                        <div class="col-md-4">
                            <div class="fg-card-soft h-100 position-relative overflow-hidden goal-card-anim">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="fw-bold text-truncate" style="max-width: 100px;"><?= htmlspecialchars($g['title']) ?></span>
                                    <span class="small" style="color: <?= $barColor ?>; font-weight: bold;"><?= $percent ?>%</span>
                                </div>
                                <div class="fg-progress mb-2" style="height: 5px; background: rgba(255,255,255,0.1);">
                                    <div class="fg-progress-bar" style="width: <?= $percent ?>%; background: <?= $barColor ?>;"></div>
                                </div>
                                <small class="text-white-50" style="font-size: 0.7rem;">
                                    Rp <?= number_format($g['current_amount'],0,',','.') ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="fg-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Transaksi Terakhir</h5>
                    <a href="cashflow.php" class="text-decoration-none text-info small">Lihat Semua &rarr;</a>
                </div>

                <?php if (empty($recentTx)): ?>
                    <div class="text-center py-4 text-muted small">Belum ada transaksi bulan ini.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-borderless align-middle mb-0">
                            <tbody>
                            <?php foreach ($recentTx as $tx): ?>
                                <tr class="tx-row-anim" style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                    <td class="ps-2" width="50">
                                        <?php if ($tx['jenis'] === 'income'): ?>
                                            <div class="bg-success bg-opacity-10 text-success rounded p-2 text-center fw-bold">IN</div>
                                        <?php else: ?>
                                            <div class="bg-danger bg-opacity-10 text-danger rounded p-2 text-center fw-bold">OUT</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-white small"><?= htmlspecialchars($tx['kategori'] ?: 'Umum') ?></div>
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            <?= date('d M Y', strtotime($tx['tanggal'])) ?>
                                        </div>
                                    </td>
                                    <td class="text-end pe-2 text-nowrap">
                                        <div class="fw-bold <?= $tx['jenis']=='income'?'text-success':'text-white' ?>">
                                            <?= $tx['jenis']=='income' ? '+' : '-' ?> 
                                            Rp <?= number_format($tx['nominal'],0,',','.') ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="fg-card h-100">
                
                <h5 class="mb-4">Menu Cepat</h5>
                <div class="d-grid gap-3 mb-4" style="grid-template-columns: 1fr 1fr; display: grid;">
                    <a href="cashflow.php" class="action-card">
                        <span class="action-icon">💸</span>
                        <div class="action-label">Catat<br>Transaksi</div>
                    </a>
                    <a href="payment.php" class="action-card">
                        <span class="action-icon">🏦</span>
                        <div class="action-label">Isi<br>Tabungan</div>
                    </a>
                    <a href="target.php" class="action-card">
                        <span class="action-icon">🎯</span>
                        <div class="action-label">Buat<br>Goal</div>
                    </a>
                    <a href="reminder.php" class="action-card">
                        <span class="action-icon">⏰</span>
                        <div class="action-label">Pasang<br>Reminder</div>
                    </a>
                </div>

                <h5 class="mb-3 border-top border-secondary border-opacity-25 pt-4">
                    Pengingat
                    <a href="reminder.php" class="float-end text-decoration-none text-muted small" style="font-size: 0.7rem;">Lihat Semua</a>
                </h5>
                
                <?php if (empty($reminders)): ?>
                    <div class="text-center py-3 text-muted small border border-secondary border-opacity-25 rounded">
                        Tidak ada pengingat pending.
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush mb-4">
                        <?php foreach ($reminders as $rem): 
                            $due = $rem['reminder_date'];
                            $today = date('Y-m-d');
                            
                            // Logika Warna & Badge
                            $dateClass = 'text-muted';
                            $badge = '';
                            
                            if ($due < $today) {
                                $dateClass = 'text-danger fw-bold';
                                $badge = '<span class="badge bg-danger" style="font-size:0.6rem">Terlewat</span>';
                            } elseif ($due == $today) {
                                $dateClass = 'text-warning fw-bold';
                                $badge = '<span class="badge bg-warning text-dark" style="font-size:0.6rem">Hari Ini</span>';
                            }
                        ?>
                        <a href="reminder.php" class="list-group-item list-group-item-action bg-transparent text-white border-bottom border-secondary border-opacity-25 px-0 py-2 tx-row-anim">
                            <div class="d-flex w-100 justify-content-between align-items-center">
                                <h6 class="mb-1" style="font-size: 0.9rem;"><?= htmlspecialchars($rem['title']) ?></h6>
                                <?= $badge ?>
                            </div>
                            <small class="<?= $dateClass ?>">
                                📅 <?= date('d M Y', strtotime($due)) ?>
                            </small>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="bg-primary bg-opacity-10 p-3 rounded-3 border border-primary border-opacity-25 mt-auto help-card-anim">
                    <h6 class="text-info fw-bold mb-1">Butuh Bantuan?</h6>
                    <p class="small text-muted mb-3">Ada kendala? Laporkan disini.</p>
                    <a href="complains/complain_new.php" class="btn btn-sm btn-info w-100 fw-bold text-dark">
                        Buat Laporan
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once "includes/footer.php"; ?>