
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();


// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: businesses.php");
    exit;

}


// Verify request
verifyCsrf();


// Get submitted values
$businessId = filter_input(
    INPUT_POST,
    'business_id',
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';


// Validate
if (!$businessId || !in_array($action, ['approve', 'reject'], true)) {

    $_SESSION['admin_flash'] = [
        'type' => 'error',
        'message' => 'Invalid business action.'
    ];

    header("Location: businesses.php");
    exit;

}


// Determine new status
$newStatus = ($action === 'approve')
    ? 'approved'
    : 'rejected';


// Check business exists and update
$stmt = $pdo->prepare("
    UPDATE businesses

    SET approval_status = ?

    WHERE id = ?
      AND approval_status = 'pending'
");

$stmt->execute([
    $newStatus,
    $businessId
]);


if ($stmt->rowCount() > 0) {

    $_SESSION['admin_flash'] = [
        'type' => 'success',
        'message' => "Business successfully {$newStatus}."
    ];

} else {

    $_SESSION['admin_flash'] = [
        'type' => 'error',
        'message' => 'Business not found or its status has already changed.'
    ];

}


// Return to businesses page
header("Location: businesses.php");

exit;

?>
