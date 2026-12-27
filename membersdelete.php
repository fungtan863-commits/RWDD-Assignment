<?php
session_start();

// Admins only
if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    exit("Access denied. Admin only.");
}

require_once __DIR__ . '/dbconn.php';

$message = '';

if (isset($_POST['undoBtn'], $_SESSION['last_deleted'])) {
    $last = $_SESSION['last_deleted'];
    $stmt = $conn->prepare("UPDATE accounts SET account_status = ? WHERE account_id = ?");
    $stmt->bind_param("si", $last['status'], $last['id']);
    $stmt->execute();
    unset($_SESSION['last_deleted']);
    $message = '?restored=1';

} elseif (isset($_POST['account_id'])) {
    $id = (int) $_POST['account_id'];

    // Remember the status before deactivating
    $stmt = $conn->prepare("SELECT account_status FROM accounts WHERE account_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && $row['account_status'] !== 'DEACTIVATED') {
        $stmt = $conn->prepare("UPDATE accounts SET account_status = 'DEACTIVATED' WHERE account_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $_SESSION['last_deleted'] = ['id' => $id, 'status' => $row['account_status']];
        $message = '?deleted=1';
    }
}

header("Location: members.php" . $message);
exit;