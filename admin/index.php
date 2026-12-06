
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();


// Total customers
$customers = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'customer'
")->fetchColumn();


// Total businesses
$businesses = $pdo->query("
    SELECT COUNT(*)
    FROM businesses
")->fetchColumn();


// Approved businesses
$approved = $pdo->query("
    SELECT COUNT(*)
    FROM businesses
    WHERE approval_status = 'approved'
")->fetchColumn();


// Pending businesses
$pending = $pdo->query("
    SELECT COUNT(*)
    FROM businesses
    WHERE approval_status = 'pending'
")->fetchColumn();


// Total repair tickets
$tickets = $pdo->query("
    SELECT COUNT(*)
    FROM repair_tickets
")->fetchColumn();


// Recent businesses
$recentBusinesses = $pdo->query("
    SELECT
        id,
        business_name,
        email,
        approval_status,
        created_at

    FROM businesses

    ORDER BY created_at DESC

    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);


// Recent repair tickets
$recentTickets = $pdo->query("
    SELECT
        rt.id,
        rt.ticket_code,
        rt.device_name,
        rt.status,
        rt.created_at,
        b.business_name

    FROM repair_tickets rt

    INNER JOIN businesses b
        ON rt.business_id = b.id

    ORDER BY rt.created_at DESC

    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);


$pageTitle = "Dashboard";

require_once __DIR__ . '/includes/header.php';

?>


<!-- WELCOME -->

<div class="welcome-section">

    <div>

        <h2>
            Welcome back,
            <?= e($_SESSION['admin_name']) ?>!
        </h2>

        <p>
            Here's what's happening with FixTrack.
        </p>

    </div>

    <div class="date-badge">
        <?= date('d M Y') ?>
    </div>

</div>


<!-- STATISTICS -->

<div class="stats-grid">


    <div class="stat-card">

        <div class="stat-heading">
            Total Customers
            <span class="stat-icon blue">♙</span>
        </div>

        <h2><?= number_format($customers) ?></h2>

        <small>Registered customers</small>

    </div>


    <div class="stat-card">

        <div class="stat-heading">
            Total Businesses
            <span class="stat-icon purple">▣</span>
        </div>

        <h2><?= number_format($businesses) ?></h2>

        <small>
            <?= number_format($approved) ?> approved
        </small>

    </div>


    <div class="stat-card">

        <div class="stat-heading">
            Pending Approvals
            <span class="stat-icon orange">◷</span>
        </div>

        <h2><?= number_format($pending) ?></h2>

        <small>Awaiting admin review</small>

        <a href="businesses.php?status=pending">
            Review applications →
        </a>

    </div>


    <div class="stat-card">

        <div class="stat-heading">
            Repair Tickets
            <span class="stat-icon green">▤</span>
        </div>

        <h2><?= number_format($tickets) ?></h2>

        <small>Total repair requests</small>

    </div>


</div>


<!-- RECENT BUSINESSES -->

<div class="panel">

    <div class="panel-header">

        <div>
            <h3>Recent Businesses</h3>

            <p>Latest business registrations</p>
        </div>

        <a href="businesses.php" class="view-link">
            View All →
        </a>

    </div>


    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Business Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Registered</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!$recentBusinesses): ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No businesses registered yet.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($recentBusinesses as $business): ?>

                    <tr>

                        <td>
                            <strong>
                                <?= e($business['business_name']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= e($business['email']) ?>
                        </td>

                        <td>

                            <span class="status <?= e($business['approval_status']) ?>">

                                <?= e(ucfirst($business['approval_status'])) ?>

                            </span>

                        </td>

                        <td>
                            <?= e(date('d M Y', strtotime($business['created_at']))) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- RECENT TICKETS -->

<div class="panel">

    <div class="panel-header">

        <div>
            <h3>Recent Repair Tickets</h3>

            <p>Latest repair activities</p>
        </div>

        <a href="tickets.php" class="view-link">
            View All →
        </a>

    </div>


    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Ticket Code</th>
                    <th>Device</th>
                    <th>Business</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

                <?php if (!$recentTickets): ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No repair tickets found.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($recentTickets as $ticket): ?>

                    <tr>

                        <td>
                            <strong>
                                <?= e($ticket['ticket_code']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= e($ticket['device_name']) ?>
                        </td>

                        <td>
                            <?= e($ticket['business_name']) ?>
                        </td>

                        <td>
                            <span class="status neutral">
                                <?= e($ticket['status']) ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
