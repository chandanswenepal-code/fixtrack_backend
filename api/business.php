<?php

require_once "../config/database.php";
require_once "../includes/functions.php";

$action = $_GET["action"] ?? "";

switch ($action) {

    // BUSINESS REGISTRATION
    case "register":

        $input = getInput();

        $ownerName = $input["full_name"] ?? "";
        $businessName = $input["business_name"] ?? "";
        $email = $input["email"] ?? "";
        $phone = $input["phone"] ?? "";
        $address = $input["address"] ?? "";
        $openingHours = $input["opening_hours"] ?? "";
        $password = $input["password"] ?? "";

        if (!$ownerName || !$businessName || !$email || !$password) {
            response(false, "Please fill in all required fields.");
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            response(false, "Email already registered.");
        }

        try {

            $pdo->beginTransaction();

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create business owner account
            $stmt = $pdo->prepare(
                "INSERT INTO users
                (role, full_name, email, phone, password_hash)
                VALUES ('business', ?, ?, ?, ?)"
            );

            $stmt->execute([
                $ownerName,
                $email,
                $phone,
                $hashedPassword
            ]);

            $ownerId = $pdo->lastInsertId();

            // Generate unique business QR token
            $qrToken = bin2hex(random_bytes(32));

            // Create business record
            $stmt = $pdo->prepare(
                "INSERT INTO businesses
                (
                    owner_user_id,
                    business_name,
                    email,
                    phone,
                    address,
                    opening_hours,
                    approval_status,
                    qr_token
                )
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?)"
            );

            $stmt->execute([
                $ownerId,
                $businessName,
                $email,
                $phone,
                $address,
                $openingHours,
                $qrToken
            ]);

            $pdo->commit();

            response(true, "Business registration submitted. Waiting for admin approval.");

        } catch (PDOException $e) {

            $pdo->rollBack();

            response(false, "Business registration failed.");
        }

case "login":

    $input = getInput();

    $email = $input["email"] ?? "";
    $password = $input["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT
            users.*,
            businesses.id AS business_id,
            businesses.business_name,
            businesses.approval_status
        FROM users
        INNER JOIN businesses
            ON users.id = businesses.owner_user_id
        WHERE users.email = ?
        AND users.role = 'business'"
    );

    $stmt->execute([$email]);

    $business = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$business ||
        !password_verify($password, $business["password_hash"])
    ) {
        response(false, "Invalid email or password.");
    }

    if (!$business["is_active"]) {
        response(false, "Your account is inactive.");
    }

    if ($business["approval_status"] !== "approved") {
        response(false, "Your business is not approved yet.");
    }

    // Generate API token
    $apiToken = bin2hex(random_bytes(32));

    // Store token
    $stmt = $pdo->prepare(
        "UPDATE users SET apiToken = ? WHERE id = ?"
    );

    $stmt->execute([$apiToken, $business["id"]]);

    response(true, "Business login successful.", [
        "user_id" => $business["id"],
        "business_id" => $business["business_id"],
        "full_name" => $business["full_name"],
        "business_name" => $business["business_name"],
        "email" => $business["email"],
        "role" => "business",
        "apiToken" => $apiToken
    ]);

    break;


case "logout":

    $user = requireLogin($pdo, "business");

    $stmt = $pdo->prepare(
        "UPDATE users SET apiToken = NULL WHERE id = ?"
    );

    $stmt->execute([$user["id"]]);

    response(true, "Logged out successfully.");

    break;

    // BUSINESS PROFILE
case "profile":

    $user = requireLogin($pdo, "business");

    $stmt = $pdo->prepare(
        "SELECT
            users.full_name,
            users.email,
            users.phone,
            businesses.id AS business_id,
            businesses.business_name,
            businesses.address,
            businesses.opening_hours,
            businesses.approval_status
        FROM users
        INNER JOIN businesses
            ON users.id = businesses.owner_user_id
        WHERE users.id = ?"
    );

    $stmt->execute([$user["id"]]);

    response(true, "Business profile retrieved.", $stmt->fetch());

    break;


case "create_ticket":

    $user = requireLogin($pdo, "business");
    $input = getInput();

    // Customer email is now optional
    $customerEmail = trim($input["customer_email"] ?? "");
    $deviceName = trim($input["device_name"] ?? "");
    $issueDescription = trim($input["issue_description"] ?? "");

    if (!$deviceName || !$issueDescription) {
        response(false, "Device name and repair issue are required.");
    }

    // If email is provided, link the ticket to an existing customer
    $customerId = null;

    if ($customerEmail !== "") {

        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            response(false, "Please enter a valid customer email.");
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM users
             WHERE email = ?
             AND role = 'customer'
             AND is_active = 1"
        );

        $stmt->execute([$customerEmail]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$customer) {
            response(false, "Customer account not found.");
        }

        $customerId = $customer["id"];
    }

    // Find authenticated business
    $stmt = $pdo->prepare(
        "SELECT id FROM businesses
         WHERE owner_user_id = ?
         AND approval_status = 'approved'"
    );

    $stmt->execute([$user["id"]]);
    $business = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$business) {
        response(false, "Business account not found or not approved.");
    }

    try {

        $pdo->beginTransaction();

        // Generate a stronger unique ticket code
        $ticketCode = "FT-" . date("Ymd") . "-"
            . strtoupper(bin2hex(random_bytes(10)));

        // Create ticket (customer_id can be NULL)
        $stmt = $pdo->prepare(
            "INSERT INTO repair_tickets
             (ticket_code, customer_id, business_id,
              device_name, issue_description, status)
             VALUES (?, ?, ?, ?, ?, 'Received')"
        );

        $stmt->execute([
            $ticketCode,
            $customerId,
            $business["id"],
            $deviceName,
            $issueDescription
        ]);

        $ticketId = $pdo->lastInsertId();

        // Initial status history
        $stmt = $pdo->prepare(
            "INSERT INTO ticket_status_history
             (ticket_id, status, changed_by, note)
             VALUES (?, 'Received', ?, ?)"
        );

        $initialNote = $customerId !== null
            ? "Repair ticket created by business."
            : "Repair ticket created. Waiting for customer QR scan.";

        $stmt->execute([
            $ticketId,
            $user["id"],
            $initialNote
        ]);

        // Notify customer only if already linked
        if ($customerId !== null) {

            $stmt = $pdo->prepare(
                "INSERT INTO notifications
                 (user_id, ticket_id, title, message)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $customerId,
                $ticketId,
                "New Repair Ticket",
                "Your repair ticket has been created. Ticket Code: "
                    . $ticketCode
            ]);
        }

        $pdo->commit();

        response(true, "Repair ticket created successfully.", [
            "ticket_id" => $ticketId,
            "ticket_code" => $ticketCode,
            "status" => "Received",
            "customer_linked" => $customerId !== null
        ]);

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        response(false, "Unable to create repair ticket.");
    }

    break;


    case "my_tickets":

    $user = requireLogin($pdo, "business");

    $stmt = $pdo->prepare(
        "SELECT
            rt.id,
            rt.ticket_code,
            rt.device_name,
            rt.issue_description,
            rt.status,
            rt.business_note,
            rt.created_at,
            rt.updated_at,
            COALESCE(u.full_name, 'Not claimed yet') AS customer_name,
            u.email AS customer_email,
            u.phone AS customer_phone
         FROM repair_tickets rt
         INNER JOIN businesses b ON rt.business_id = b.id
         LEFT JOIN users u ON rt.customer_id = u.id
         WHERE b.owner_user_id = ?
         ORDER BY rt.created_at DESC"
    );

    $stmt->execute([$user["id"]]);

    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    response(true, "Business tickets retrieved successfully.", $tickets);


    case "ticket_detail":

    $user = requireLogin($pdo, "business");

    $ticketId = $_GET["ticket_id"] ?? "";

    if (!$ticketId) {
        response(false, "Ticket ID is required.");
    }

    $stmt = $pdo->prepare(
        "SELECT
            rt.*,
         COALESCE(u.full_name, 'Not claimed yet') AS customer_name,
         u.email AS customer_email,
         u.phone AS customer_phone
         FROM repair_tickets rt
         INNER JOIN businesses b ON rt.business_id = b.id
         LEFT JOIN users u ON rt.customer_id = u.id
         WHERE rt.id = ? AND b.owner_user_id = ?"
    );

    $stmt->execute([$ticketId, $user["id"]]);

    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        response(false, "Ticket not found.");
    }

    // Retrieve status history
    $stmt = $pdo->prepare(
        "SELECT status, note, changed_at
         FROM ticket_status_history
         WHERE ticket_id = ?
         ORDER BY changed_at ASC"
    );

    $stmt->execute([$ticketId]);

    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    response(true, "Ticket details retrieved successfully.", [
        "ticket" => $ticket,
        "history" => $history
    ]);


    case "update_status":

    $user = requireLogin($pdo, "business");
    $input = getInput();

    $ticketId = $input["ticket_id"] ?? "";
    $newStatus = $input["status"] ?? "";
    $businessNote = trim($input["business_note"] ?? "");

    $allowedStatuses = [
        "Received",
        "In Progress",
        "Ready for Pickup",
        "Picked Up",
        "Cancelled"
    ];

    if (!$ticketId || !in_array($newStatus, $allowedStatuses, true)) {
        response(false, "Invalid ticket ID or status.");
    }

    // Verify ticket belongs to this business
    $stmt = $pdo->prepare(
        "SELECT rt.id, rt.customer_id, rt.status
         FROM repair_tickets rt
         INNER JOIN businesses b ON rt.business_id = b.id
         WHERE rt.id = ? AND b.owner_user_id = ?"
    );

    $stmt->execute([$ticketId, $user["id"]]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ticket) {
        response(false, "Ticket not found.");
    }

    // Prevent changes after a ticket is completed or cancelled
    if (in_array($ticket["status"], ["Picked Up", "Cancelled"], true)) {
        response(false, "This ticket is already closed.");
    }

    try {

        $pdo->beginTransaction();

        // Update ticket
        $stmt = $pdo->prepare(
            "UPDATE repair_tickets
             SET status = ?, business_note = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $newStatus,
            $businessNote,
            $ticketId
        ]);

        // Save status history
        $stmt = $pdo->prepare(
            "INSERT INTO ticket_status_history
             (ticket_id, status, changed_by, note)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $ticketId,
            $newStatus,
            $user["id"],
            $businessNote
        ]);

        // Notify customer only if the ticket has been claimed
if ($ticket["customer_id"] !== null) {

    $message = "Your repair ticket status has been updated to: "
        . $newStatus;

    if ($businessNote !== "") {
        $message .= ". Note: " . $businessNote;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO notifications
         (user_id, ticket_id, title, message)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $ticket["customer_id"],
        $ticketId,
        "Repair Status Updated",
        $message
    ]);

}

        $pdo->commit();

        response(true, "Ticket status updated successfully.");

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        response(false, "Unable to update ticket status.");
    }

    default:

        response(false, "Invalid business action.");
}
