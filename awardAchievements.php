<?php

require_once 'dbconn.php';
require_once 'achievementFunctions.php';

// Get the current user's account ID

$accountID = $_SESSION['account_id'];

// Example: the user's role
$role = $_SESSION['role'];

// Count completed rides for this user
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total FROM rides WHERE account_id = ? AND ride_status = 'Completed'"
);

$stmt->bind_param("i", $accountID);
$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

$totalRides = (int)$row['total'];

$stmt->close();

// Prepare statistics
$stats = [
    'RIDES_COMPLETED' => $totalRides
];

// Check and award achievements
$newAchievements = awardAchievements($conn, $accountID, $role, $stats);

// Display newly earned achievements
foreach ($newAchievements as $achievement) {
    echo "Congratulations! You have earned: " .
         htmlspecialchars($achievement);
}

// Get both users involved in the ride
$stmt = $conn->prepare(
    "SELECT commuter_account_id, driver_account_id
     FROM ride_requests
     WHERE ride_id = ?"
);

$stmt->bind_param("i", $rideId);
$stmt->execute();

$ride = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Award achievements to the commuter
if (!empty($ride['commuter_account_id'])) {

    $newAchievements = awardAchievements(
        $conn,
        (int)$ride['commuter_account_id']
    );
}

// Award achievements to the driver
if (!empty($ride['driver_account_id'])) {

    $newAchievements = awardAchievements(
        $conn,
        (int)$ride['driver_account_id']
    );
}
?>