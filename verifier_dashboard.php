<?php
session_start();
require_once 'dbconn.php';

if (empty($_SESSION['account_id'])) {
    header('Location: login.php');
    exit;
}

$verifier_id = (int) $_SESSION['account_id'];
$verifier_name = $_SESSION['full_name'] ?? 'Tan Xuan Fung';

$search = trim($_GET['search_user'] ?? '');
$status_filter = $_GET['vehicle_status'] ?? '';

$pending_sql = "SELECT
                    rv.verification_id,
                    rv.ride_id,
                    rv.co2_saved_kg,
                    rv.congestion_saved_minutes,
                    rv.vehicles_reduced,
                    rv.verification_status,
                    rv.verification_notes,
                    rr.commuter_account_id,
                    rr.driver_account_id,
                    rr.pickup_location,
                    rr.destination,
                    rr.passenger_count,
                    rr.distance_km,
                    rr.ride_status,
                    rr.requested_at,
                    c.full_name AS commuter_name,
                    c.email AS commuter_email,
                    sp.student_id AS commuter_tp,
                    d.full_name AS driver_name,
                    v.car_brand,
                    v.car_model,
                    v.license_plate,
                    v.vehicle_status
                FROM ride_verifications rv
                JOIN ride_requests rr ON rv.ride_id = rr.ride_id
                JOIN accounts c ON rr.commuter_account_id = c.account_id
                LEFT JOIN student_profiles sp ON c.account_id = sp.account_id
                LEFT JOIN accounts d ON rr.driver_account_id = d.account_id
                LEFT JOIN vehicles v ON rr.vehicle_id = v.vehicle_id
                WHERE rv.verification_status = 'PENDING'";

$params = [];
$types = '';

if ($search !== '') {
    $pending_sql .= " AND (sp.student_id LIKE ? OR c.full_name LIKE ? OR c.email LIKE ? OR v.license_plate LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

if ($status_filter !== '' && in_array($status_filter, ['ACTIVE', 'INACTIVE'], true)) {
    $pending_sql .= " AND v.vehicle_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$pending_sql .= " ORDER BY rr.requested_at DESC, rv.verification_id DESC";

$stmt = mysqli_prepare($conn, $pending_sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$pending_res = mysqli_stmt_get_result($stmt);

$archive_sql = "SELECT
                    rv.verification_id,
                    rv.ride_id,
                    rv.co2_saved_kg,
                    rv.verification_status,
                    rv.verification_notes,
                    rv.verified_at,
                    rr.pickup_location,
                    rr.destination,
                    rr.distance_km,
                    c.full_name AS commuter_name,
                    sp.student_id AS commuter_tp,
                    d.full_name AS driver_name,
                    verifier.full_name AS verifier_name
                FROM ride_verifications rv
                JOIN ride_requests rr ON rv.ride_id = rr.ride_id
                JOIN accounts c ON rr.commuter_account_id = c.account_id
                LEFT JOIN student_profiles sp ON c.account_id = sp.account_id
                LEFT JOIN accounts d ON rr.driver_account_id = d.account_id
                LEFT JOIN accounts verifier ON rv.verifier_account_id = verifier.account_id
                WHERE rv.verification_status IN ('VERIFIED', 'REJECTED')
                ORDER BY rv.verified_at DESC, rv.verification_id DESC";
$archive_res = mysqli_query($conn, $archive_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport Verifier - GreenCommute APU</title>
    <style>
        * { font-family: Verdana, Geneva, Tahoma, sans-serif; box-sizing: border-box; }
        body { margin: 0; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        .btn-approve { background: #2e7d32; color: #fff; border: none; padding: 6px 10px; cursor: pointer; }
        .btn-reject { background: #c62828; color: #fff; border: none; padding: 6px 10px; cursor: pointer; }
        .filter-box { margin: 15px 0; padding: 12px; background: #f5f5f5; }
        .flash { padding: 10px 14px; margin: 12px 0; border-radius: 4px; background: #e8f5e9; border: 1px solid #2e7d32; }
        .flash.error { background: #ffebee; border-color: #c62828; }
        .muted { color: #666; font-size: 0.85em; }
    </style>
</head>
<body>
   
    <?php require_once __DIR__ . '/verifierHeader.php'; ?>

    <h2>Transport Verifier Control Panel</h2>
    <p>Verifier: <strong><?php echo htmlspecialchars($verifier_name); ?></strong> (ID #<?php echo $verifier_id; ?>)</p>

    <?php if (!empty($_SESSION['flash_message'])): ?>
        <div class="flash <?php echo ($_SESSION['flash_type'] ?? '') === 'error' ? 'error' : ''; ?>">
            <?php echo htmlspecialchars($_SESSION['flash_message']); ?>
        </div>
        <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <div class="filter-box">
        <form action="verifier_dashboard.php" method="get">
            <label for="search_user">Search TP / Name / Plate:</label>
            <input id="search_user" type="text" name="search_user" value="<?php echo htmlspecialchars($search); ?>">

            <label for="vehicle_status">Vehicle Status:</label>
            <select id="vehicle_status" name="vehicle_status">
                <option value="">All</option>
                <option value="ACTIVE" <?php if ($status_filter === 'ACTIVE') echo 'selected'; ?>>ACTIVE</option>
                <option value="INACTIVE" <?php if ($status_filter === 'INACTIVE') echo 'selected'; ?>>INACTIVE</option>
            </select>

            <button type="submit">Filter</button>
            <a href="verifier_dashboard.php">Reset</a>
        </form>
    </div>

    <h3>Pending Ride Verifications</h3>
    <?php if ($pending_res && mysqli_num_rows($pending_res) > 0): ?>
        <table>
            <tr>
                <th>Ride / Ver. ID</th>
                <th>Commuter (TP)</th>
                <th>Driver &amp; Vehicle</th>
                <th>Route</th>
                <th>Pax / Dist</th>
                <th>CO₂ Saved (kg)</th>
                <th>Action &amp; Notes</th>
            </tr>
            <?php while ($row = mysqli_fetch_assoc($pending_res)): ?>
                <?php
                $distance = (float) ($row['distance_km'] ?? 0);
                $pax = max(1, (int) ($row['passenger_count'] ?? 1));
                $co2 = (float) ($row['co2_saved_kg'] ?? 0);
                if ($co2 <= 0 && $distance > 0) {
                    // Fallback estimate: ~0.12 kg CO2 per passenger-km saved vs solo car
                    $co2 = round($distance * $pax * 0.12, 3);
                }
                ?>
                <tr>
                    <td>
                        Ride #<?php echo (int) $row['ride_id']; ?><br>
                        <span class="muted">Ver #<?php echo (int) $row['verification_id']; ?></span>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['commuter_name']); ?><br>
                        <span class="muted"><?php echo htmlspecialchars($row['commuter_tp'] ?? 'No TP'); ?></span>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['driver_name'] ?? 'Unassigned'); ?><br>
                        <span class="muted">
                            <?php
                            $veh = trim(($row['car_brand'] ?? '') . ' ' . ($row['car_model'] ?? ''));
                            $plate = $row['license_plate'] ?? '';
                            echo htmlspecialchars($veh !== '' ? "$veh ($plate)" : 'No vehicle');
                            ?>
                        </span>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($row['pickup_location']); ?><br>
                        <span class="muted">&rarr; <?php echo htmlspecialchars($row['destination']); ?></span>
                    </td>
                    <td>
                        <?php echo $pax; ?> pax<br>
                        <span class="muted"><?php echo number_format($distance, 2); ?> km</span>
                    </td>
                    <td><?php echo number_format($co2, 3); ?></td>
                    <td>
                        <form action="verify_action.php" method="post">
                            <input type="hidden" name="verification_id" value="<?php echo (int) $row['verification_id']; ?>">
                            <input type="hidden" name="ride_id" value="<?php echo (int) $row['ride_id']; ?>">
                            <input type="hidden" name="co2_saved_kg" value="<?php echo htmlspecialchars((string) $co2); ?>">
                            <input type="text" name="verification_notes" placeholder="Feedback / reason" required>
                            <button type="submit" name="action" value="approve" class="btn-approve">Approve</button>
                            <button type="submit" name="action" value="reject" class="btn-reject">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No pending ride verifications found.</p>
    <?php endif; ?>

    <hr>
    <h3>Audit Archive (Processed Verifications)</h3>
    <?php if ($archive_res && mysqli_num_rows($archive_res) > 0): ?>
        <table>
            <tr>
                <th>Ride ID</th>
                <th>Commuter (TP)</th>
                <th>Driver</th>
                <th>CO₂ (kg)</th>
                <th>Status</th>
                <th>Verifier</th>
                <th>Notes</th>
                <th>Verified At</th>
            </tr>
            <?php while ($ar = mysqli_fetch_assoc($archive_res)): ?>
                <tr>
                    <td>#<?php echo (int) $ar['ride_id']; ?></td>
                    <td>
                        <?php echo htmlspecialchars($ar['commuter_name']); ?>
                        (<?php echo htmlspecialchars($ar['commuter_tp'] ?? 'N/A'); ?>)
                    </td>
                    <td><?php echo htmlspecialchars($ar['driver_name'] ?? 'Unassigned'); ?></td>
                    <td><?php echo number_format((float) $ar['co2_saved_kg'], 3); ?></td>
                    <td><?php echo htmlspecialchars($ar['verification_status']); ?></td>
                    <td><?php echo htmlspecialchars($ar['verifier_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($ar['verification_notes'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($ar['verified_at'] ?? ''); ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No processed verifications yet.</p>
    <?php endif; ?>

    <?php
    if ($stmt) {
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);
    include 'footer.php';
    ?>
</body>
</html>