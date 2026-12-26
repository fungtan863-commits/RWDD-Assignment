<?php
declare(strict_types=1);
// Data for stdhomepage.php. Nothing here prints any HTML.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only a logged-in user can see this page, and only their own data.
if (empty($_SESSION['account_id'])) {
    http_response_code(401);
    exit('Please log in to see this page.');
}
$accountId = (int) $_SESSION['account_id'];

// Build the 13-month window: the same month last year through the current month
$now = new DateTimeImmutable('now');
$rangeStart = $now->modify('first day of this month')->modify('-12 months')->setTime(0, 0, 0);
$rangeEnd   = $now->modify('last day of this month')->setTime(23, 59, 59);
$rangeText  = $rangeStart->format('M Y') . ' – ' . $rangeEnd->format('M Y');

// Weekly window: rolling last 7 days (inclusive of today)
$weekStart = $now->modify('-6 days')->setTime(0, 0, 0);
$weekEnd   = $now->setTime(23, 59, 59);

// Initialize monthly buckets (ensures all 13 months appear even with zero rides)
$monthKeys   = [];
$monthLabels = [];
$co2Monthly  = [];
$congMonthly = [];

$cursor = $rangeStart;
while ($cursor <= $rangeEnd) {
    $key = $cursor->format('Y-m');
    $monthKeys[]   = $key;
    $monthLabels[] = $cursor->format("M 'y");
    $co2Monthly[$key]  = 0.0;
    $congMonthly[$key] = 0.0;
    $cursor = $cursor->modify('+1 month');
}

// Default display values
$userFullName     = 'Guest User';
$weeklyCo2        = 0.0;
$weeklyCongestion = 0.0;
$yearlyCo2Total   = 0.0;
$yearlyCongTotal  = 0.0;
$dbError          = null;

try {
    require_once __DIR__ . '/dbconn.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Database connection ($conn) was not initialized by dbconn.php.');
    }

    mysqli_set_charset($conn, 'utf8mb4');

    // 1. Fetch user's full name (first name + last name)
    $userStmt = $conn->prepare(
        'SELECT full_name
         FROM accounts
         WHERE account_id = ?
         LIMIT 1'
    );
    if ($userStmt === false) {
        throw new RuntimeException('Failed to prepare user query: ' . $conn->error);
    }
    $userStmt->bind_param('i', $accountId);
    $userStmt->execute();
    $userRow = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    if ($userRow && !empty($userRow['full_name'])) {
        $userFullName = trim((string) $userRow['full_name']);
    }

    // 2. Fetch weekly CO2 (kg) and congestion saved (minutes)
    $weekStartStr = $weekStart->format('Y-m-d H:i:s');
    $weekEndStr   = $weekEnd->format('Y-m-d H:i:s');

    $weeklyStmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(rv.co2_saved_kg), 0) AS weekly_co2,
            COALESCE(SUM(rv.congestion_saved_minutes), 0) AS weekly_congestion
         FROM ride_verifications rv
         INNER JOIN ride_requests rr ON rv.ride_id = rr.ride_id
         WHERE (rr.commuter_account_id = ? OR rr.driver_account_id = ?)
           AND rv.verification_status = 'VERIFIED'
           AND rv.verified_at >= ?
           AND rv.verified_at <= ?"
    );
    if ($weeklyStmt === false) {
        throw new RuntimeException('Failed to prepare weekly query: ' . $conn->error);
    }
    $weeklyStmt->bind_param('iiss', $accountId, $accountId, $weekStartStr, $weekEndStr);
    $weeklyStmt->execute();
    $weeklyRow = $weeklyStmt->get_result()->fetch_assoc();
    $weeklyStmt->close();

    if ($weeklyRow) {
        $weeklyCo2        = (float) $weeklyRow['weekly_co2'];
        $weeklyCongestion = (float) $weeklyRow['weekly_congestion'];
    }

    // 3. Fetch monthly CO2 and congestion saved (the last 13 months)
    $rangeStartStr = $rangeStart->format('Y-m-d H:i:s');
    $rangeEndStr   = $rangeEnd->format('Y-m-d H:i:s');

    $monthlyStmt = $conn->prepare(
        "SELECT
            DATE_FORMAT(rv.verified_at, '%Y-%m') AS month_key,
            COALESCE(SUM(rv.co2_saved_kg), 0) AS total_co2,
            COALESCE(SUM(rv.congestion_saved_minutes), 0) AS total_congestion
         FROM ride_verifications rv
         INNER JOIN ride_requests rr ON rv.ride_id = rr.ride_id
         WHERE (rr.commuter_account_id = ? OR rr.driver_account_id = ?)
           AND rv.verification_status = 'VERIFIED'
           AND rv.verified_at >= ?
           AND rv.verified_at <= ?
         GROUP BY DATE_FORMAT(rv.verified_at, '%Y-%m')
         ORDER BY month_key ASC"
    );
    if ($monthlyStmt === false) {
        throw new RuntimeException('Failed to prepare monthly query: ' . $conn->error);
    }
    $monthlyStmt->bind_param('iiss', $accountId, $accountId, $rangeStartStr, $rangeEndStr);
    $monthlyStmt->execute();
    $monthlyResult = $monthlyStmt->get_result();

    while ($row = $monthlyResult->fetch_assoc()) {
        $key = (string) $row['month_key'];
        if (array_key_exists($key, $co2Monthly)) {
            $co2Monthly[$key]  = round((float) $row['total_co2'], 2);
            $congMonthly[$key] = round((float) $row['total_congestion'], 2);
        }
    }
    $monthlyStmt->close();

    $yearlyCo2Total  = array_sum($co2Monthly);
    $yearlyCongTotal = array_sum($congMonthly);
} catch (Throwable $e) {
    error_log('stdhomepage_data.php database error: ' . $e->getMessage());
    $dbError = 'Unable to load live ride data right now. Please verify your database connection.';
}

$chartPayload = [
    'labels'     => $monthLabels,
    'co2'        => array_values($co2Monthly),
    'congestion' => array_values($congMonthly),
    'rangeText'  => $rangeText,
];
$chartJson = json_encode(
    $chartPayload,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);