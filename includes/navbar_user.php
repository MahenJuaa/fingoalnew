<?php
// includes/navbar_user.php
$userName = $_SESSION['name'] ?? 'User';
?>
<nav class="navbar navbar-expand-lg navbar-dark fg-nav sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="dashboard.php">
            <img src="assets/img/fingoal.png" alt="FinGoal" height="30" class="me-2">
            <span>Fin<span class="text-info">Goal</span></span>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#fgNavbarUser">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="fgNavbarUser">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-3 gap-3">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>"
                       href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'target.php' ? 'active' : '' ?>"
                       href="target.php">Plan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'cashflow.php' ? 'active' : '' ?>"
                       href="cashflow.php">Cashflow</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'reminder.php' ? 'active' : '' ?>"
                       href="reminder.php">Reminder</a>
                </li>
            </ul>
            
            <div class="d-flex align-items-center gap-3">
                <a href="profile/settings.php" class="text-decoration-none text-light small d-none d-md-inline hover-underline">
                    Hi, <?= htmlspecialchars($userName) ?>
                </a>
                
                <a href="profile/settings.php" class="text-decoration-none">
                    <div class="fg-avatar text-uppercase fw-bold">
                        <?= strtoupper(substr($userName, 0, 1)) ?>
                    </div>
                </a>
            </div>
        </div>
    </div>
</nav>