<?php
session_start();
include '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<style>
    *{font-family: Verdana, Geneva, Tahoma, sans-serif; box-sizing: border-box;}
    body { margin: 0; padding 20px;}
    table{ width: 100%; border-collapse: collapse; margin-top: 15px;}
    th, td {border: 1px solid padding: 8px; text-align: Left;}
    .btn-approve{background: #2e7d32; color: #fff; border:none; padding: 5px 10px; cursor: pointer;}
    .btn-reject{ background: #c62828; color: #fff; vorder: none; padding: 5px 10px; cursor: pointer;}
    .filter-box {margin: 15px 0; padding: 10px; background: #f5f5f5;}
</style>
<body>
    <?php include 'header.php'?>

    <h2>Transport Verifier Control Panel</h2>
    <p>Verifier: <strong>Tan Xuan Fung</strong></p>

    <div class='filter-box'>
        <form action="verifier_dashboard.php" method="post">
            <label>Search TP Number: </label>
            <input type="text" name="search_user" value="<?php echo isset($_GET['search_user']) ? htmlspecialchars($_GET['search_user']) : ''; ?>">

            <label>Transport Mode: </label>
            <select name="mode">
                <option value="">All Modes</option>
                <option value="Shuttle Bus" <?php if(($_GET['mode'] ?? '') == 'Shuttle Bus') echo 'selected'; ?>>Shuttle Bus</option>
                <option value="Carpool" <?php if(($_GET['mode'] ?? '') == 'Carpool') echo 'selected'; ?>>Carpool</option>
            </select>

            <input type="submit" value="Filter">
            <a href="verifier_dashboard.php">Reset</a>
        </form>
    </div>


    <h3>Pending Submissions</h3>
    <?php
    $query = "Select cl.*, u.full_name, u.tp_number, u.role
              FROM Commute_Logs cl
              JOIN Users u ON cl.user_id = u.user_id
              WHERE cl.status = 'Pending'";

    if(!empty($_GET['search_user'])){
        $search = mysqli_real_escape_string($conn, $_GET['search_user']);
        $query .= " AND (u.tp_number LIKE '%search%' OR u.full_name LIKe '%$search')";
    }
    if(!empty($_GET['mode'])){
        $mode = mysqli_real_escape_string($conn, $_GET['mode']);
        $query .= " AND cl.transprort_mode = '$mode'";
    }
    $query .= "ORDER BY cl.submitted_at DESC";

    $results = mysqli_query($conn, $query);

    if ($results && mysqli_num_rows($results) > 0){
        echo"<table>";
        echo"<tr>
                <th>Log ID</th>
                <th>Name (TP)</th>
                <th>Role / Type</th>
                <th>Mode</th>
                <th>Distance (km)</th>
                <th>CO2 Saved (kg)</th>
                <th>Action & Notes</th>
              </tr>";
        
        while ($row = mysqli_fetch_assoc($results)) {
            echo"<tr>";
            echo"<td>" . $row['log_id'] . "</td>";
            echo"<td>" . htmlspecialchars($row['full_name'])  . "(" . htmlspecialchars($row['tp_number']) . ")</td>";
            echo"<td>" . htmlspecialchars($row['role']) . " / " . htmlspecialchars($row['log_type']) . "</td>";
            echo"<td>" . htmlspecialchars($row['transport_mode']) . "</td>";
            echo"<td>" . $row['distance_km'] . "</td>";
            echo"<td>" . $row['co2_saved'] . "</td>";
            echo"<td>" 
                    <form action='verify_action.php' method='post' style='display:inline;'>
                        <input type="hidden" name='log_id' value='" . $row['log_id'] . "'>
                        <input type="hidden" name='user_id' value='" . $row['user_id'] . "'>
                        <input type="hidden" name='co2_saved' value='" . $row['co2_saved'] . "'>
                        <input type="text" name='verifier_notes' placeholder='Feedback / reason' required>
                        <button type='submit' name='action' value='approve' class='btn-approve'>Approve</button>
                        <button type='submit' name='action' value='reject' class='btn-reject'>Reject</button>
                </form>
            </td>";
        echo "</tr>";
        }
        echo "</table>";
    }else{
        echo"<p>No pending records found.</p>";
    }
    ?>

    <hr>
    <h3>Audit Archieve (Processed Logs)</h3>
    <?php
    $archive_query = "Select cl.*, u.full_name, u.tp_number
                      From Commute_Logs cl
                      JOIN Users u ON cl.user_id = u.user_id
                      WHERE cl.status IN ('Approved', 'Rejected')
                      ORDER BY cl.submitted_at DESC";
    $archive_res = mysqli_query($conn, $archive_query);

    if($archive_res && mysqli_num_rows($archieve_res) > 0){
        echo "<table>";
        echo "<tr>
                <th>Log ID</th>
                <th>User</th>
                <th>Mode</th>
                <th>Status</th>
                <th>Verifier Notes</th>
              </tr>
        while ($ar = mysqli_fetch_assoc($archieve_res)){
            echo "<tr>";
            echo "<td>" . $ar['log_id'] . "</td>";
            echo "<td>" . htmlspecialchars($ar['log_id']) . "</td>";
            echo "<td>" . htmlspecialchars($ar['transport_mode']) . "</td>";
            echo "<td>" . $ar['status'] . "</td>";
            echo "<td>" . htmlspecialchars($ar['verifier_notes']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        }else{
            echo "<p>No processed logs yet.</p>";
        }

    mysqli_close($conn);
    include 'footer.php';
    ?>
</body>
</html>