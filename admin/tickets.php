
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();


// Search
$search = trim($_GET['search'] ?? '');


// Status filter
$status = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'Received',
    'In Progress',
    'Ready for Pickup',
    'Picked Up',
    'Cancelled'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}


// Base query
$sql = "
    SELECT

        rt.id,
        rt.ticket_code,
        rt.device_name,
        rt.issue_description,
        rt.status,
        rt.business_note,
        rt.created_at,
        rt.updated_at,

        b.business_name,

        u.full_name AS customer_name,
        u.email AS customer_email

    FROM repair_tickets rt

    INNER JOIN businesses b
        ON rt.business_id = b.id

    LEFT JOIN users u
        ON rt.customer_id = u.id

    WHERE 1 = 1
";

$params = [];


// Status filter
if ($status !== 'all') {

    $sql .= " AND rt.status = ? ";

    $params[] = $status;

}


// Search filter
if ($search !== '') {

    $sql .= "
        AND (
            rt.ticket_code LIKE ?
            OR rt.device_name LIKE ?
            OR b.business_name LIKE ?
            OR u.full_name LIKE ?
        )
    ";

    $searchTerm = "%{$search}%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

}


// Latest first
$sql .= " ORDER BY rt.created_at DESC";


// Execute query
$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);


$pageTitle = "Repair Tickets";

require_once __DIR__ . '/includes/header.php';

?>


<div class="welcome-section">

    <div>

        <h2>Repair Ticket Management</h2>

        <p>
            Monitor repair requests across all businesses.
        </p>

    </div>

</div>


<div class="panel">


    <!-- FILTERS -->

    <div class="search-area">

        <form method="GET">

            <input
                type="text"
                name="search"
                placeholder="Search ticket, device, business..."
                value="<?= e($search) ?>"
            >


            <select name="status">

                <?php foreach ($allowedStatuses as $s): ?>

                    <option
                        value="<?= e($s) ?>"
                        <?= $status === $s ? 'selected' : '' ?>
                    >

                        <?= e($s === 'all' ? 'All Statuses' : $s) ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <button type="submit" class="btn primary-btn">
                Apply Filters
            </button>


            <?php if ($search !== '' || $status !== 'all'): ?>

                <a href="tickets.php" class="btn secondary-btn">
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>


    <div class="panel-header">

        <div>

            <h3>All Repair Tickets</h3>

            <p>
                <?= count($tickets) ?> tickets found
            </p>

        </div>

    </div>


    <!-- TICKETS TABLE -->

    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Ticket</th>
                    <th>Device / Issue</th>
                    <th>Business</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>

            </thead>


            <tbody>

                <?php if (!$tickets): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No repair tickets found.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($tickets as $ticket): ?>

                    <tr>

                        <td>

                            <strong>
                                <?= e($ticket['ticket_code']) ?>
                            </strong>

                        </td>


                        <td>

                            <strong>
                                <?= e($ticket['device_name']) ?>
                            </strong>

                            <small class="table-sub">
                                <?= e($ticket['issue_description']) ?>
                            </small>

                        </td>


                        <td>
                            <?= e($ticket['business_name']) ?>
                        </td>


                        <td>

                            <?= e($ticket['customer_name'] ?? 'Not claimed') ?>

                            <?php if ($ticket['customer_email']): ?>

                                <small class="table-sub">
                                    <?= e($ticket['customer_email']) ?>
                                </small>

                            <?php endif; ?>

                        </td>


                        <td>

                            <span class="status neutral">
                                <?= e($ticket['status']) ?>
                            </span>

                        </td>


                        <td>
                            <?= e(date('d M Y', strtotime($ticket['created_at']))) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
