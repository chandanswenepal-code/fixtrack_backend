
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();


// Filter
$status = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'pending',
    'approved',
    'rejected'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}


// Fetch businesses
$sql = "
    SELECT
        b.id,
        b.business_name,
        b.email,
        b.phone,
        b.address,
        b.opening_hours,
        b.approval_status,
        b.created_at,

        u.full_name AS owner_name,
        u.email AS owner_email,
        u.phone AS owner_phone

    FROM businesses b

    INNER JOIN users u
        ON b.owner_user_id = u.id
";

$params = [];

if ($status !== 'all') {

    $sql .= " WHERE b.approval_status = ? ";

    $params[] = $status;
}

$sql .= " ORDER BY b.created_at DESC";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$businesses = $stmt->fetchAll(PDO::FETCH_ASSOC);


$pageTitle = "Businesses";

require_once __DIR__ . '/includes/header.php';

?>


<div class="welcome-section">

    <div>

        <h2>Business Management</h2>

        <p>
            Review and manage registered businesses.
        </p>

    </div>

</div>


<!-- FILTERS -->

<div class="filter-tabs">

    <?php foreach ($allowedStatuses as $filter): ?>

        <a
            href="?status=<?= e($filter) ?>"
            class="<?= $status === $filter ? 'selected' : '' ?>"
        >

            <?= e(ucfirst($filter)) ?>

        </a>

    <?php endforeach; ?>

</div>


<!-- BUSINESS TABLE -->

<div class="panel">

    <div class="panel-header">

        <div>
            <h3>Registered Businesses</h3>

            <p>
                <?= count($businesses) ?> businesses found
            </p>
        </div>

    </div>


    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>Business</th>
                    <th>Owner</th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>

            </thead>


            <tbody>

                <?php if (!$businesses): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No businesses found.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($businesses as $business): ?>

                    <tr>

                        <td>

                            <strong>
                                <?= e($business['business_name']) ?>
                            </strong>

                            <small class="table-sub">
                                <?= e($business['address'] ?? 'No address') ?>
                            </small>

                        </td>


                        <td>

                            <?= e($business['owner_name']) ?>

                            <small class="table-sub">
                                <?= e($business['owner_email']) ?>
                            </small>

                        </td>


                        <td>

                            <?= e($business['email']) ?>

                            <small class="table-sub">
                                <?= e($business['phone'] ?? 'No phone') ?>
                            </small>

                        </td>


                        <td>

                            <span class="status <?= e($business['approval_status']) ?>">

                                <?= e(ucfirst($business['approval_status'])) ?>

                            </span>

                        </td>


                        <td>
                            <?= e(date('d M Y', strtotime($business['created_at']))) ?>
                        </td>


                        <td>

                            <?php if ($business['approval_status'] === 'pending'): ?>

                                <div class="action-buttons">

                                    <form
                                        method="POST"
                                        action="business_action.php"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="business_id"
                                            value="<?= (int)$business['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="approve"
                                            class="btn approve-btn"
                                        >
                                            Approve
                                        </button>

                                    </form>


                                    <form
                                        method="POST"
                                        action="business_action.php"
                                        onsubmit="return confirm('Are you sure you want to reject this business?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="business_id"
                                            value="<?= (int)$business['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="btn reject-btn"
                                        >
                                            Reject
                                        </button>

                                    </form>

                                </div>

                            <?php else: ?>

                                <span class="muted">No action</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
