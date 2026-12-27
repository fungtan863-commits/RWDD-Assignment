<?php
session_start();
// Check if is admin
if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit("Access denied. Admin only.");
}

require_once __DIR__ . '/dbconn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['account_id'])) {
    $id = (int) $_POST['account_id'];
    // Deactivate instead of deleting, so linked records stay intact
    $stmt = $conn->prepare(
        "UPDATE accounts SET account_status = 'DEACTIVATED' WHERE account_id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: members.php?deleted=1");
    exit;
}
header("Location: members.php");
exit;