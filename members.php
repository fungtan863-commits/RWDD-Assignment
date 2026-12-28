<?php
session_start();
if (strtolower($_SESSION['role'] ?? '') !== 'admin') {
    exit("Access denied. Admin only.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members</title>
</head>
<style>
/*Mobile responsive design*/
@media screen and (max-width: 430px) {

    /* General page layout */
    body {
        margin: 0;
        padding: 0;
        font-size: 14px;
        width: 100%;
        overflow-x: hidden;
    }

    /* Header */
    header {
        padding: 12px;
        text-align: center;
    }

    header h1 {
        font-size: 22px;
    }

    /* Navigation bar */
    nav {
        display: flex;
        flex-direction: column;
        width: 100%;
        gap: 5px;
    }

    nav a {
        display: block;
        width: 100%;
        padding: 12px 0;
        text-align: center;
        box-sizing: border-box;
    }

    /* Main content */
    main,
    .container,
    .content {
        width: 100%;
        padding: 12px;
        box-sizing: border-box;
    }

    /* Headings */
    h1 {
        font-size: 24px;
    }

    h2 {
        font-size: 20px;
    }

    /* Buttons */
    button,
    input[type="submit"] {
        width: 100%;
        padding: 12px;
        font-size: 15px;
        box-sizing: border-box;
    }

    /* Input fields */
    input,
    select,
    textarea {
        width: 100%;
        padding: 10px;
        margin-bottom: 10px;
        box-sizing: border-box;
    }

    /* Tables */
    .table-container {
        width: 100%;
        overflow-x: auto;
    }

    table {
        width: 100%;
        min-width: 600px;
        border-collapse: collapse;
    }

    th,
    td {
        padding: 8px;
        font-size: 12px;
        white-space: nowrap;
    }

    /* Footer */
    footer {
        padding: 15px;
        text-align: center;
        font-size: 12px;
    }

    footer a {
        display: block;
        padding: 5px;
    }
}
</style>
<body style="margin:0; background:#1B4332;">
<?php require_once __DIR__ . '/navRole.php'; ?>
<?php include 'memberStyle.php'; ?>
<div class="members">

<!-- Undo button -->
<form action="membersdelete.php" method="post">
    <input type="submit" name="undoBtn" value="Undo last delete"
        <?= isset($_SESSION['last_deleted']) ? '' : 'disabled style="opacity:0.5"' ?>>
</form>

<h2>Filter role</h2>
<form action="members.php" method="get">
    Role:
    <input type="text" name="role" placeholder="Enter role">
    <input type="submit" value="Filter" name="submitBtn">
    <button type="button" onclick="window.location.href='members.php'">Clear</button>
</form>

<?php
include 'dbconn.php';

if (isset($_GET['deleted'])) {
    echo "<p style='color:green;'>Member deleted successfully!</p>";
}
if (isset($_GET['restored'])) {
    echo "<p style='color:green;'>Member restored.</p>";
}

// Show everyone, or only the role that was searched
$role = trim($_GET['role'] ?? '');

$query = "SELECT a.account_id, a.full_name, a.email, a.phone_number,
                 a.account_status, r.role_name
          FROM accounts a
          JOIN account_roles ar ON a.account_id = ar.account_id
          JOIN roles r ON ar.role_id = r.role_id
          WHERE a.account_status <> 'DEACTIVATED'
            AND (? = '' OR r.role_name = ?)
          ORDER BY a.account_id, r.role_id";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $role, $role);
$stmt->execute();
$results = $stmt->get_result();

if ($results->num_rows > 0) {
    echo "<p>" . $results->num_rows . " records found</p>";
    echo "<table>";
    echo "<tr><th>Account ID</th><th>Full Name</th><th>Email</th>"
       . "<th>Phone Number</th><th>Role</th><th>Account Status</th><th>Action</th></tr>";

    while ($row = $results->fetch_assoc()) {
        echo "<tr>";
        foreach (['account_id', 'full_name', 'email', 'phone_number', 'role_name', 'account_status'] as $col) {
            echo "<td>" . htmlspecialchars($row[$col] ?? '') . "</td>";
        }
        echo "<td><form action='membersdelete.php' method='post' "
           . "onsubmit=\"return confirm('Are you sure you want to delete this member?');\">"
           . "<input type='hidden' name='account_id' value='" . (int) $row['account_id'] . "'>"
           . "<input type='submit' name='deleteBtn' value='Delete'>"
           . "</form></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No records found</p>";
}

$stmt->close();
mysqli_close($conn);
?>
</div>
<?php include 'footer.php'; ?>
</body>
</html>