<?php
// Checks the ride status for AJAX, and holds the code shared by the ride pages.
session_start();

if (empty($_SESSION['account_id'])) {
    http_response_code(401);
    exit('Please log in to see this page.');
}
$accountId = (int) $_SESSION['account_id'];
$_SESSION['token'] ??= bin2hex(random_bytes(16));

// Hide the alert printed by dbconn.php, so redirects and JSON still work.
ob_start();
require_once __DIR__ . '/dbconn.php';
ob_end_clean();

// Which page belongs to which status.
const PAGES = [
    'REQUESTING' => 'rideRequest.php',
    'AWAITING'   => 'awaitingride.php',
    'DRIVING'    => 'rideDriving.php',
    'COMPLETED'  => 'rideComplete.php',
];

function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function go(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Returns the ride only if it belongs to this user.
function findRide(mysqli $conn, int $rideId, int $accountId): ?array
{
    $stmt = $conn->prepare(
        'SELECT r.*, a.full_name AS driver_name,
                v.car_brand, v.car_model, v.car_color, v.license_plate
           FROM ride_requests r
           LEFT JOIN accounts a ON a.account_id = r.driver_account_id
           LEFT JOIN vehicles v ON v.vehicle_id = r.vehicle_id
          WHERE r.ride_id = ? AND r.commuter_account_id = ?'
    );
    $stmt->bind_param('ii', $rideId, $accountId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Google Maps embed, the same no-key format that mapembeds.com produces.
function mapUrl(string $from, string $to): string
{
    return 'https://maps.google.com/maps?' . http_build_query(['saddr' => $from, 'daddr' => $to, 'output' => 'embed']);
}

function pageTop(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #fff; color: #16324a; line-height: 1.5; }

        /* Desktop mode (wider than 430px) */
        main { max-width: 720px; margin: 0 auto; padding: 32px 24px; }
        h1 { font-size: 1.75rem; margin-bottom: 20px; }
        iframe { display: block; width: 100%; height: 360px; border: 0; border-radius: 12px; margin-bottom: 16px; }
        .card { background: #F0F8FF; border: 1px solid #d3e6f7; border-radius: 12px; padding: 20px; }
        label, dt { display: block; color: #4a6478; margin-top: 12px; }
        input, select { width: 100%; padding: 10px; font: inherit; border: 1px solid #9bbbd6; border-radius: 8px; background: #fff; }
        dd { font-weight: 600; overflow-wrap: anywhere; }
        button { width: 100%; margin-top: 20px; padding: 12px; font: inherit; font-weight: 600; border: 0; border-radius: 8px; cursor: pointer; }
        .confirm { background: #9bd46a; color: #14300a; }
        .cancel { background: #c11e38; color: #fff; }
        .notice { font-weight: 600; margin-bottom: 12px; }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main { padding: 20px 12px; }
            h1 { font-size: 1.375rem; }
            iframe { height: 240px; }
            .card { padding: 14px; }
        }
    </style>
</head>
<body>
    <main>
        <h1><?= e($title) ?></h1>
    <?php
}

// When the browser requests this file itself, reply with the status as JSON.
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    session_write_close();
    header('Content-Type: application/json');

    $rideId = (int) ($_GET['id'] ?? 0);
    $ride = findRide($conn, $rideId, $accountId);
    $status = $ride['ride_status'] ?? '';

    echo json_encode([
        'status' => $status,
        'page'   => isset(PAGES[$status]) ? PAGES[$status] . '?id=' . $rideId : 'bookaride.php',
    ]);
}

// Draws rideRequest, awaitingride, rideDriving and rideComplete.
function showRide(string $pageStatus): void
{
    global $conn, $accountId;

$rideId = (int) ($_GET['id'] ?? 0);
$ride = findRide($conn, $rideId, $accountId);
if (!$ride) {
    go('bookaride.php');
}

// Cancel button: only allowed before pick-up.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['token'], $_POST['token'] ?? '')) {
    $stmt = $conn->prepare(
        "UPDATE ride_requests SET ride_status = 'CANCELED'
          WHERE ride_id = ? AND commuter_account_id = ? AND ride_status IN ('REQUESTING','AWAITING')"
    );
    $stmt->bind_param('ii', $rideId, $accountId);
    $stmt->execute();
    if ($stmt->affected_rows === 1) {
        go('bookaride.php');
    }
    go('rideDriving.php?id=' . $rideId); // Too late to cancel.
}

// Send the user to the page that matches the current status.
$status = $ride['ride_status'];
if ($status !== $pageStatus) {
    go(isset(PAGES[$status]) ? PAGES[$status] . '?id=' . $rideId : 'bookaride.php');
}

pageTop([
    'REQUESTING' => 'Finding your ride',
    'AWAITING'   => 'Your driver is on the way',
    'DRIVING'    => 'On the way',
    'COMPLETED'  => 'Ride completed',
][$status]);
?>
<?php if ($status === 'COMPLETED'): ?>
    <p class="card">Your ride has been completed</p>
<?php else: ?>
    <iframe title="Route map" src="<?= e(mapUrl($ride['pickup_location'], $ride['destination'])) ?>"></iframe>
    <section class="card">
        <?php if ($status === 'DRIVING'): ?><p class="notice">You have been picked up</p><?php endif; ?>
        <dl>
            <dt>Pick-up location</dt><dd><?= e($ride['pickup_location']) ?></dd>
            <dt>Destination</dt><dd><?= e($ride['destination']) ?></dd>
            <dt>Number of people</dt><dd><?= (int) $ride['passenger_count'] ?></dd>
            <dt>Requested at</dt><dd><?= e(date('j F Y, g:i A', strtotime($ride['requested_at']))) ?></dd>
            <?php if ($status !== 'REQUESTING'): ?>
                <dt>Driver</dt><dd><?= e($ride['driver_name'] ?? 'Not assigned') ?></dd>
                <dt>Vehicle</dt>
                <dd><?= $ride['license_plate']
                    ? e("{$ride['car_color']} {$ride['car_brand']} {$ride['car_model']}, {$ride['license_plate']}")
                    : 'Not assigned' ?></dd>
            <?php endif; ?>
        </dl>
        <?php if ($status !== 'DRIVING'): ?>
            <form method="post">
                <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                <button class="cancel" type="submit">Cancel</button>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>
</main>
<script>
<?php if ($status === 'COMPLETED'): ?>
    setTimeout(() => location.href = 'rideReviews.php?id=<?= $rideId ?>', 5000);
<?php else: ?>
    // AJAX: check the status every 3 seconds without refreshing the page.
    async function checkStatus() {
        try {
            const response = await fetch('ride_status.php?id=<?= $rideId ?>', { cache: 'no-store' });
            const data = await response.json();
            if (response.ok && data.status !== '<?= $status ?>') {
                location.replace(data.page);
                return;
            }
        } catch (error) {
            console.error(error); // Try again on the next check.
        }
        setTimeout(checkStatus, 3000);
    }
    setTimeout(checkStatus, 3000);
<?php endif; ?>
</script>
</body>
</html>
<?php
}
