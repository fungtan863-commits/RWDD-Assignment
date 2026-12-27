<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members</title>
</head>
<body>

<h2>Filter role</h2>

<form action="#" method="get">
    Role:
    <input type="text" name="role" placeholder="Enter role">
    <input type="submit" value="Send Data" name="submitBtn">
    <input type="reset" value="Clear">
</form>

<?php
include 'dbconn.php';

if (isset($_GET['deleted'])) {
    echo "<p style='color:green;'>Member deleted successfully!</p>";
}

if (isset($_GET['submitBtn'])) {
    $role = $_GET['role'];
    $query = "SELECT 
                a.account_id,
                a.full_name,
                a.email,
                a.phone_number,
                a.account_status,
                ar.role_id,
                r.role_name
              FROM accounts a
              JOIN account_roles ar
                ON a.account_id = ar.account_id
              JOIN roles r
                ON ar.role_id = r.role_id
              WHERE r.role_name = ?";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $results = $stmt->get_result();

    if ($results->num_rows > 0) {
        echo "<br>" . $results->num_rows . " records found<br><br>";
        echo "<table border='1' cellpadding='5' cellspacing='3'>";
        echo "<tr>";
        echo "<th>Account ID</th>";
        echo "<th>Full Name</th>";
        echo "<th>Email</th>";
        echo "<th>Phone Number</th>";
        echo "<th>Role</th>";
        echo "<th>Account Status</th>";
        echo "<th>Action</th>";
        echo "</tr>";

        while ($row = mysqli_fetch_assoc($results)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['account_id']) . "</td>";
            echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . htmlspecialchars($row['phone_number']) . "</td>";
            echo "<td>" . htmlspecialchars($row['role_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['account_status']) . "</td>";
            echo "<td>";
            echo "<form action='deleteMember.php' method='post' onsubmit=\"return confirm('Are you sure you want to delete this member?');\">";
            echo "<input type='hidden' name='account_id' value='" . htmlspecialchars($row['account_id'], ENT_QUOTES, 'UTF-8') . "'>";
            echo "<input type='submit' name='deleteBtn' value='Delete'>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<br>No records found";
    }
    $stmt->close();
}
mysqli_close($conn);
?>
</body>
</html>