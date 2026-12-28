<?php
// Nothing may be printed before header() below, so the site header is included inside <body>.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only a logged-in user can see this page.
if (empty($_SESSION['account_id'])) {
    http_response_code(401);
    exit('Please log in to see this page.');
}
$accountId = (int) $_SESSION['account_id'];
$_SESSION['token'] ??= bin2hex(random_bytes(16));

// Hide the alert printed by dbconn.php.
ob_start();
require_once __DIR__ . '/dbconn.php';
ob_end_clean();

$rideId = (int) ($_GET['id'] ?? 0);
$error = '';
$done = isset($_GET['sent']) ? 'Thank you, your report has been sent.' : '';

// What the user sees => what is saved. The saved values are the ones ride_reports accepts.
$categories = [
    'Late arrival'   => 'LATE_ARRIVAL',
    'Wrong location' => 'WRONG_LOCATION',
    'Rude'           => 'MISCONDUCT',
    'Reckless rider' => 'UNSAFE_DRIVING',
    'Other'          => 'OTHER',
];

// The ride must be yours, completed and within 3 days of drop-off.
$stmt = $conn->prepare(
    "SELECT driver_account_id FROM ride_requests
      WHERE ride_id = ? AND commuter_account_id = ? AND ride_status = 'COMPLETED'
        AND driver_account_id IS NOT NULL
        AND NOW() <= COALESCE(destination_reached_at, requested_at) + INTERVAL 3 DAY"
);
$stmt->bind_param('ii', $rideId, $accountId);
$stmt->execute();
$ride = $stmt->get_result()->fetch_assoc();

if (!$ride) {
    $error = 'This ride cannot be reported.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $categories[$_POST['category'] ?? ''] ?? '';
    $description = trim($_POST['description'] ?? '');

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '') || $category === '' || $description === '') {
        $error = 'Choose a reason, describe what happened and try again.';
    } else {
        try {
            // report_status and reported_at are filled in by the database.
            $stmt = $conn->prepare(
                'INSERT INTO ride_reports
                    (ride_id, reporter_account_id, reported_account_id, report_category, report_description)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('iiiss', $rideId, $accountId, $ride['driver_account_id'], $category, $description);
            $stmt->execute();
            // Redirect so that refreshing the page does not send the report twice.
            header('Location: rideReport.php?id=' . $rideId . '&sent=1');
            exit;
        } catch (mysqli_sql_exception $ex) {
            error_log($ex->getMessage());
            $error = 'Could not send your report. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ride report</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #fff; color: #16324a; line-height: 1.5; }

        /* Desktop mode (wider than 430px) */
        main { max-width: 720px; margin: 0 auto; padding: 32px 24px; }
        h1 { font-size: 1.75rem; margin-bottom: 20px; }
        .card { background: #F0F8FF; border: 1px solid #d3e6f7; border-radius: 12px; padding: 20px; }
        label { display: block; margin-top: 12px; }
        select, textarea { width: 100%; padding: 10px; font: inherit; border: 1px solid #9bbbd6; border-radius: 8px; background: #fff; }
        main button { width: 100%; margin-top: 16px; padding: 12px; font: inherit; font-weight: 600; border: 0; border-radius: 8px; background: #c11e38; color: #fff; cursor: pointer; }
        p { font-weight: 600; }
        main a { display: inline-block; margin-top: 16px; color: #16324a; }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main { padding: 20px 12px; }
            h1 { font-size: 1.375rem; }
            .card { padding: 14px; }
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navRole.php'; ?>
    <main>
        <h1>Ride report</h1>
        <div class="card">
            <?php if ($done): ?>
                <p role="status"><?= htmlspecialchars($done) ?></p>
            <?php else: ?>
                <?php if ($error): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
                <?php if ($ride): ?>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token']) ?>">
                        <label for="category">Reason</label>
                        <select id="category" name="category" required>
                            <option value="">Choose a reason</option>
                            <?php foreach (array_keys($categories) as $label): ?>
                                <option><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="description">What happened?</label>
                        <textarea id="description" name="description" rows="5" maxlength="1000" required></textarea>
                        <button type="submit">Submit report</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <a href="tripHistory.php">Back to trip history</a>
        </div>
    </main>
    <?php include 'footer.php'?>
</body>
</html>