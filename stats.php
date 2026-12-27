<?php
require_once __DIR__ . '/dbconn.php';

$sql = "SELECT
    (SELECT COUNT(*) FROM accounts WHERE account_status <> 'DEACTIVATED') AS members,
    (SELECT COUNT(*) FROM user_achievements) AS achievements,
    (SELECT COALESCE(SUM(co2_saved_kg), 0) FROM ride_verifications
      WHERE verification_status = 'VERIFIED') AS co2,
    (SELECT COALESCE(SUM(congestion_saved_minutes), 0) FROM ride_verifications
      WHERE verification_status = 'VERIFIED') AS minutes";

$result = mysqli_query($conn, $sql);
if (!$result) {
    die("Query error: " . mysqli_error($conn));
}
$stats = mysqli_fetch_assoc($result);