<?php
require_once __DIR__ . '/navRole.php'; 
// session_start();

// Only a logged-in user can see this page, and only their own rides.
if (empty($_SESSION['account_id'])) {
    http_response_code(401);
    exit('Please log in to see this page.');
}
$accountId = (int) $_SESSION['account_id'];

// Escape text before printing it into HTML.
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function showTime(?string $value): string
{
    return $value ? date('j F Y, g:i A', strtotime($value)) : 'Not recorded';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trip history</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #fff; color: #16324a; line-height: 1.5; }

        /* Desktop mode (wider than 430px) */
        main { max-width: 720px; margin: 0 auto; padding: 32px 24px; }
        h1 { font-size: 1.75rem; margin-bottom: 20px; }
        .card { background: #F0F8FF; border: 1px solid #d3e6f7; border-radius: 12px; padding: 20px; margin-bottom: 16px; }
        h2 { font-size: 1.2rem; overflow-wrap: anywhere; }
        dl { display: grid; grid-template-columns: 180px 1fr; gap: 6px 12px; margin-top: 12px; }
        dt { color: #4a6478; }
        dd { font-weight: 600; }
        .actions { display: flex; gap: 12px; margin-top: 16px; }
        .actions a { flex: 1; padding: 10px; border-radius: 8px; text-align: center; font-weight: 600; text-decoration: none; }
        .review { background: #9bd46a; color: #14300a; }
        .report { background: #c11e38; color: #fff; }
        .expired { margin-top: 16px; font-weight: 600; }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main { padding: 20px 12px; }
            h1 { font-size: 1.375rem; }
            .card { padding: 14px; }
            h2 { font-size: 1rem; }
            dl { grid-template-columns: 1fr; gap: 0; }
            dd { margin-bottom: 8px; }
            .actions { flex-direction: column; gap: 8px; }
        }
    </style>
</head>
<body>
<?php
$rides = [];
$error = '';

try {
    require_once __DIR__ . '/dbconn.php';

    // Rides this user took as the commuter. within_window is 1 for 3 days after drop-off.
    $stmt = $conn->prepare(
        "SELECT r.ride_id, r.pickup_location, r.destination, r.requested_at,
                r.driver_arrived_at, r.destination_reached_at,
                a.full_name AS driver_name,
                v.car_brand, v.car_model, v.car_color, v.license_plate,
                NOW() <= COALESCE(r.destination_reached_at, r.requested_at) + INTERVAL 3 DAY AS within_window
           FROM ride_requests r
           LEFT JOIN accounts a ON a.account_id = r.driver_account_id
           LEFT JOIN vehicles v ON v.vehicle_id = r.vehicle_id
          WHERE r.commuter_account_id = ? AND r.ride_status = 'COMPLETED'
          ORDER BY r.requested_at DESC"
    );
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $rides = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $ex) {
    error_log($ex->getMessage());
    $error = 'Could not load your trips. Please try again.';
}
?>
    <main>
        <h1>Trip history</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= e($error) ?></p>
        <?php elseif (empty($rides)): ?>
            <p>You have no completed rides yet.</p>
        <?php endif; ?>

        <?php foreach ($rides as $ride): ?>
            <article class="card">
                <h2><?= e($ride['pickup_location']) ?> to <?= e($ride['destination']) ?></h2>
                <dl>
                    <?php if ($ride['within_window']): ?>
                        <dt>Driver</dt>
                        <dd><?= e($ride['driver_name'] ?? 'Not recorded') ?></dd>
                        <dt>Vehicle</dt>
                        <dd><?= $ride['license_plate']
                            ? e("{$ride['car_color']} {$ride['car_brand']} {$ride['car_model']}, {$ride['license_plate']}")
                            : 'Not recorded' ?></dd>
                    <?php endif; ?>
                    <dt>Requested at</dt>
                    <dd><?= showTime($ride['requested_at']) ?></dd>
                    <dt>Picked up at</dt>
                    <dd><?= showTime($ride['driver_arrived_at']) ?></dd>
                    <dt>Dropped off at</dt>
                    <dd><?= showTime($ride['destination_reached_at']) ?></dd>
                </dl>
                <?php if ($ride['within_window']): ?>
                    <div class="actions">
                        <a class="review" href="rideReview.php?id=<?= (int) $ride['ride_id'] ?>">Ride review</a>
                        <a class="report" href="rideReport.php?id=<?= (int) $ride['ride_id'] ?>">Ride report</a>
                    </div>
                <?php else: ?>
                    <p class="expired">You are unable view driver details, review or report after 3 days</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </main>
    <?php include 'footer.php'?>
</body>
</html>
