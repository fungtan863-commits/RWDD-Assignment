<?php
session_start();
// Check whether the user is an admin
if (!isset($_SESSION['role']) ||
    strtolower($_SESSION['role']) != 'admin') {
    http_response_code(403);
    exit("Access denied. Admin only.");
}
$adminName = $_SESSION['name'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Admin Homepage</title>
    <style>
        :root {
            --bg-page: #1B4332;
            --bg-header: #264653;
            --bg-card: #FAFAFA;
            --text-light: #FAF7F2;
            --text-dark: #18181B;
            --radius: 16px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--bg-page);
            font-family: "Segoe UI", Arial, sans-serif;
        }
        .page-shell {
            max-width: 1200px;
            margin: auto;
            padding: 24px 20px 40px;
        }
        /* Welcome section */
        .hero-card {
            background-color: var(--bg-header);
            color: var(--text-light);
            border-radius: var(--radius);
            padding: 30px;
            margin-bottom: 24px;
        }
        .hero-card h1 {
            margin: 0 0 8px;
            font-size: 2rem;
        }
        .hero-card p {
            margin: 0;
            opacity: 0.8;
        }
        /* Statistics */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 24px;
        }
        .stat-box {
            background: rgba(250,247,242,0.1);
            border: 1px solid rgba(250,247,242,0.2);
            padding: 18px;
            border-radius: 12px;
        }
        .stat-title {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
        }
        /* Management section */
        .section-title {
            color: var(--text-light);
            font-size: 1.4rem;
            margin: 0 0 16px;
        }
        .management-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        .management-card {
            background-color: var(--bg-card);
            color: var(--text-dark);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .management-card h2 {
            margin: 0 0 10px;
            font-size: 1.2rem;
        }
        .management-card p {
            color: #52525B;
            font-size: 0.9rem;
            min-height: 42px;
        }
        .management-card a {
            display: inline-block;
            background-color: #264653;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .management-card a:hover {
            background-color: #1B4332;
        }
        /* System overview */
        .overview-card {
            background-color: var(--bg-card);
            border-radius: var(--radius);
            padding: 24px;
            color: var(--text-dark);
        }
        @media (max-width: 600px) {
            .stats-grid,
            .management-grid {
                grid-template-columns: 1fr;
            }
            .hero-card {
                padding: 22px;
            }
            .hero-card h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members</title>
</head>
<body>
<?php require_once __DIR__ . '/navRole.php'; ?>
<?php include 'memberStyle.php'; ?>
<div class="members">                 
<h2>Filter role</h2>
<form action="#" method="get">
    Role:
    <input type="text" name="role" placeholder="Enter role">
    <input type="submit" value="Send Data" name="submitBtn">
    <button type="button" onclick="document.querySelector('.members table').style.display='none'">Clear</button>
    <?php if (isset($_SESSION['last_deleted'])): ?>
    <form action="membersdelete.php" method="post" style="margin-top:12px">
    <input type="submit" name="undoBtn" value="Undo last delete"
        <?= isset($_SESSION['last_deleted']) ? '' : 'disabled' ?>>
</form>
    <?php endif; ?>

<?php if (isset($_GET['restored'])): ?>
    <p style="color:green;">Member restored.</p>
<?php endif; ?>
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
              WHERE r.role_name = ? AND a.account_status <> 'DEACTIVATED'";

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
            echo "<form action='membersdelete.php' method='post' onsubmit=\"return confirm('Are you sure you want to delete this member?');\">";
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
<?php include 'footer.php'?>
</body>
</html>