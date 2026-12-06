
<?php

require_once __DIR__ . '/auth.php';

requireAdmin();

$currentPage = basename($_SERVER['PHP_SELF']);

$pageTitle = $pageTitle ?? 'Dashboard';

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | FixTrack Admin</title>

    <link rel="stylesheet" href="assets/styles.css">

</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="brand">

            <div class="brand-icon">F</div>

            <div>
                <h2>FixTrack</h2>
                <span>ADMIN PANEL</span>
            </div>

        </div>

        <div class="nav-heading">
            MAIN MENU
        </div>

        <nav class="sidebar-nav">

            <a href="index.php"
               class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">

                <span>▦</span>
                Dashboard

            </a>

            <a href="businesses.php"
               class="<?= in_array($currentPage, ['businesses.php', 'business_action.php']) ? 'active' : '' ?>">

                <span>▣</span>
                Businesses

            </a>

            <a href="users.php"
               class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">

                <span>♙</span>
                Customers

            </a>

            <a href="tickets.php"
               class="<?= $currentPage === 'tickets.php' ? 'active' : '' ?>">

                <span>▤</span>
                Repair Tickets

            </a>

        </nav>

        <div class="sidebar-bottom">

            <div class="admin-profile">

                <div class="profile-avatar">
                    A
                </div>

                <div>
                    <strong>
                        <?= e($_SESSION['admin_name'] ?? 'Admin') ?>
                    </strong>

                    <small>Administrator</small>
                </div>

            </div>

            <a href="logout.php" class="logout-link">
                ↪ &nbsp; Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <header class="topbar">

            <div>
                <small>FIXTRACK / ADMIN</small>

                <h1><?= e($pageTitle) ?></h1>
            </div>

            <div class="topbar-right">

                <span class="online-dot"></span>

                System Dashboard

            </div>

        </header>


        <div class="content-area">

            <?php if ($flash): ?>

                <div class="alert <?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>

            <?php endif; ?>
