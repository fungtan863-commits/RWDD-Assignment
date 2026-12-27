<?php
session_start();
include 'dbconn.php';

// Check admin access
$role = strtoupper($_SESSION['active_role'] ?? $_SESSION['role'] ?? '');
if ($role != 'ADMIN') {
    exit("Access denied.");
}

// Check whether delete button was submitted
if (isset($_POST['deleteBtn'])) {
    $account_id = $_POST['account_id'];
    // Delete account
    $query = "UPDATE accounts SET account_status = 'DEACTIVATED' WHERE account_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $account_id);
    if ($stmt->execute()) {
        header("Location: members.php?deleted=success");
        exit();
    } else {
        echo "Error deleting member: " . $stmt->error;
    }
    $stmt->close();
}
$conn->close();
?>