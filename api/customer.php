<?php

require_once "../config/database.php";
require_once "../includes/functions.php";

$action = $_GET["action"] ?? "";

switch ($action) {

    // ==========================================
    // CUSTOMER REGISTRATION
    // ==========================================

    case "register":

        $input = getInput();

        $name = trim($input["full_name"] ?? "");
        $email = trim($input["email"] ?? "");
        $phone = trim($input["phone"] ?? "");
        $password = $input["password"] ?? "";

        if (!$name || !$email || !$password) {
            response(false, "Please fill in all required fields.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            response(false, "Please enter a valid email address.");
        }

        if (strlen($password) < 6) {
            response(false, "Password must contain at least 6 characters.");
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            response(false, "Email already registered.");
        }

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare(
            "INSERT INTO users
             (role, full_name, email, phone, password_hash)
             VALUES ('customer', ?, ?, ?, ?)"
        );

        $stmt->execute([
            $name,
            $email,
            $phone,
            $hashedPassword
        ]);

        response(true, "Customer registered successfully.");

        break;


    // ==========================================
    // CUSTOMER LOGIN
    // ==========================================

    case "login":

        $input = getInput();

        $email = trim($input["email"] ?? "");
        $password = $input["password"] ?? "";

        $stmt = $pdo->prepare(
            "SELECT * FROM users
             WHERE email = ? AND role = 'customer'"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$user ||
            !password_verify($password, $user["password_hash"])
        ) {
            response(false, "Invalid email or password.");
        }

        if (!$user["is_active"]) {
            response(false, "Your account is inactive.");
        }

        // Generate API token
        $apiToken = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare(
            "UPDATE users SET apiToken = ? WHERE id = ?"
        );

        $stmt->execute([
            $apiToken,
            $user["id"]
        ]);

        response(true, "Login successful.", [
            "user_id" => $user["id"],
            "full_name" => $user["full_name"],
            "email" => $user["email"],
            "phone" => $user["phone"],
            "role" => "customer",
            "apiToken" => $apiToken
        ]);

        break;


    // ==========================================
    // CUSTOMER PROFILE
    // ==========================================

    case "profile":

        $user = requireLogin($pdo, "customer");

        response(true, "Customer profile retrieved.", [
            "user_id" => $user["id"],
            "full_name" => $user["full_name"],
            "email" => $user["email"],
            "phone" => $user["phone"]
        ]);

        break;


case "claim_ticket":

    // Identify the logged-in customer
    $user = requireLogin($pdo, "customer");

    $input = getInput();
    $ticketCode = trim($input["ticket_code"] ?? "");

    if (!$ticketCode) {
        response(false, "QR ticket code is required.");
    }

    try {

        $pdo->beginTransaction();

        // Lock the ticket while it is being claimed
        $stmt = $pdo->prepare(
            "SELECT id, customer_id, ticket_code
             FROM repair_tickets
             WHERE ticket_code = ?
             FOR UPDATE"
        );

        $stmt->execute([$ticketCode]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            $pdo->rollBack();
            response(false, "Invalid repair ticket QR code.");
        }

        // Already claimed by this customer
        if ((string)$ticket["customer_id"] === (string)$user["id"]) {

            $pdo->commit();

            response(true, "This ticket is already linked to your account.", [
                "ticket_id" => $ticket["id"],
                "ticket_code" => $ticket["ticket_code"],
                "already_linked" => true
            ]);
        }

        // Already claimed by another customer
        if ($ticket["customer_id"] !== null) {

            $pdo->rollBack();

            response(false, "This ticket is already linked to another customer.");
        }

        // Link ticket to authenticated customer
        $stmt = $pdo->prepare(
            "UPDATE repair_tickets
             SET customer_id = ?
             WHERE id = ?
             AND customer_id IS NULL"
        );

        $stmt->execute([
            $user["id"],
            $ticket["id"]
        ]);

        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            response(false, "Unable to claim this ticket.");
        }

        // Notify customer that the ticket was linked
        $stmt = $pdo->prepare(
            "INSERT INTO notifications
             (user_id, ticket_id, title, message)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $user["id"],
            $ticket["id"],
            "Repair Ticket Added",
            "Ticket " . $ticketCode .
            " has been successfully linked to your account."
        ]);

        $pdo->commit();

        response(true, "Repair ticket successfully added to your account.", [
            "ticket_id" => $ticket["id"],
            "ticket_code" => $ticketCode,
            "already_linked" => false
        ]);

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        response(false, "Unable to claim repair ticket.");
    }

    break;


    // ==========================================
    // VIEW ALL CUSTOMER TICKETS
    // ==========================================

    case "my_tickets":

        $user = requireLogin($pdo, "customer");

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
                b.business_name,
                b.address AS business_address,
                b.phone AS business_phone
             FROM repair_tickets rt
             INNER JOIN businesses b
                ON rt.business_id = b.id
             WHERE rt.customer_id = ?
             ORDER BY rt.created_at DESC"
        );

        $stmt->execute([$user["id"]]);

        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        response(
            true,
            "Customer tickets retrieved successfully.",
            $tickets
        );

        break;


    // ==========================================
    // TRACK TICKET USING TICKET CODE
    // ==========================================

    case "track_ticket":

        $user = requireLogin($pdo, "customer");

        $ticketCode = trim($_GET["ticket_code"] ?? "");

        if (!$ticketCode) {
            response(false, "Ticket code is required.");
        }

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
                b.business_name,
                b.address AS business_address,
                b.phone AS business_phone
             FROM repair_tickets rt
             INNER JOIN businesses b
                ON rt.business_id = b.id
             WHERE rt.ticket_code = ?
             AND rt.customer_id = ?"
        );

        $stmt->execute([
            $ticketCode,
            $user["id"]
        ]);

        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            response(false, "Ticket not found.");
        }

        response(
            true,
            "Ticket retrieved successfully.",
            $ticket
        );

        break;


    // ==========================================
    // VIEW TICKET DETAILS AND HISTORY
    // ==========================================

    case "ticket_detail":

        $user = requireLogin($pdo, "customer");

        $ticketId = $_GET["ticket_id"] ?? "";

        if (!$ticketId) {
            response(false, "Ticket ID is required.");
        }

        $stmt = $pdo->prepare(
            "SELECT
                rt.*,
                b.business_name,
                b.address AS business_address,
                b.phone AS business_phone
             FROM repair_tickets rt
             INNER JOIN businesses b
                ON rt.business_id = b.id
             WHERE rt.id = ?
             AND rt.customer_id = ?"
        );

        $stmt->execute([
            $ticketId,
            $user["id"]
        ]);

        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket) {
            response(false, "Ticket not found.");
        }

        // Retrieve repair status history
        $stmt = $pdo->prepare(
            "SELECT
                status,
                note,
                changed_at
             FROM ticket_status_history
             WHERE ticket_id = ?
             ORDER BY changed_at ASC"
        );

        $stmt->execute([$ticketId]);

        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        response(
            true,
            "Ticket details retrieved successfully.",
            [
                "ticket" => $ticket,
                "history" => $history
            ]
        );

        break;


    // ==========================================
    // VIEW CUSTOMER NOTIFICATIONS
    // ==========================================

    case "notifications":

        $user = requireLogin($pdo, "customer");

        $stmt = $pdo->prepare(
            "SELECT
                id,
                ticket_id,
                title,
                message,
                is_read,
                created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC"
        );

        $stmt->execute([$user["id"]]);

        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        response(
            true,
            "Notifications retrieved successfully.",
            $notifications
        );

        break;


    // ==========================================
    // MARK NOTIFICATION AS READ
    // ==========================================

    case "mark_notification_read":

        $user = requireLogin($pdo, "customer");

        $input = getInput();

        $notificationId = $input["notification_id"] ?? "";

        if (!$notificationId) {
            response(false, "Notification ID is required.");
        }

        $stmt = $pdo->prepare(
            "UPDATE notifications
             SET is_read = 1
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([
            $notificationId,
            $user["id"]
        ]);

        if ($stmt->rowCount() === 0) {

            // Check whether the notification already exists
            $check = $pdo->prepare(
                "SELECT id FROM notifications
                 WHERE id = ? AND user_id = ?"
            );

            $check->execute([
                $notificationId,
                $user["id"]
            ]);

            if (!$check->fetch()) {
                response(false, "Notification not found.");
            }
        }

        response(true, "Notification marked as read.");

        break;


    // ==========================================
    // CUSTOMER LOGOUT
    // ==========================================

    case "logout":

        $user = requireLogin($pdo, "customer");

        $stmt = $pdo->prepare(
            "UPDATE users
             SET apiToken = NULL
             WHERE id = ?"
        );

        $stmt->execute([$user["id"]]);

        response(true, "Logged out successfully.");

        break;


    // ==========================================
    // INVALID ACTION
    // ==========================================

    default:

        response(false, "Invalid customer action.");

        break;
}
