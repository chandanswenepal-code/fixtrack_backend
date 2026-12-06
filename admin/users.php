
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();


// Search
$search = trim($_GET['search'] ?? '');


// Base query
$sql = "
    SELECT
        id,
        full_name,
        email,
        phone,
        is_active,
        created_at

    FROM users

    WHERE role = 'customer'
";

$params = [];


// Apply search
if ($search !== '') {

    $sql .= "
        AND (
            full_name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
        )
    ";

    $searchTerm = "%{$search}%";

    $params = [
        $searchTerm,
        $searchTerm,
        $searchTerm
    ];

}


// Sort
$sql .= " ORDER BY created_at DESC";


// Execute
$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);


$pageTitle = "Customers";

require_once __DIR__ . '/includes/header.php';

?>


<div class="welcome-section">

    <div>

        <h2>Customer Management</h2>

        <p>
            View customers registered on FixTrack.
        </p>

    </div>

</div>


<div class="panel">


    <!-- SEARCH -->

    <div class="search-area">

        <form method="GET">

            <input
                type="text"
                name="search"
                placeholder="Search name, email or phone..."
                value="<?= e($search) ?>"
            >

            <button type="submit" class="btn primary-btn">
                Search
            </button>

            <?php if ($search !== ''): ?>

                <a href="users.php" class="btn secondary-btn">
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- CUSTOMER TABLE -->

    <div class="panel-header">

        <div>
            <h3>Registered Customers</h3>

            <p>
                <?= count($customers) ?> customers found
            </p>
        </div>

    </div>


    <div class="table-container">

        <table>

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Account Status</th>
                    <th>Registered</th>
                </tr>

            </thead>


            <tbody>

                <?php if (!$customers): ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No customers found.
                        </td>
                    </tr>

                <?php endif; ?>


                <?php foreach ($customers as $customer): ?>

                    <tr>

                        <td>
                            #<?= (int)$customer['id'] ?>
                        </td>


                        <td>
                            <strong>
                                <?= e($customer['full_name']) ?>
                            </strong>
                        </td>


                        <td>
                            <?= e($customer['email']) ?>
                        </td>


                        <td>
                            <?= e($customer['phone'] ?? '—') ?>
                        </td>


                        <td>

                            <?php if ($customer['is_active']): ?>

                                <span class="status approved">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="status rejected">
                                    Inactive
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>
                            <?= e(date('d M Y', strtotime($customer['created_at']))) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
