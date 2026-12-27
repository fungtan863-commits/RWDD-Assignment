<?php
require_once __DIR__ . '/navRole.php'; 
// session_start();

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
$done = '';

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
    $error = 'This ride cannot be reviewed.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!hash_equals($_SESSION['token'], $_POST['token'] ?? '') || $rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5 and try again.';
    } else {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO ride_reviews
                    (ride_id, reviewer_account_id, reviewed_account_id, rating, review_comment)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('iiiis', $rideId, $accountId, $ride['driver_account_id'], $rating, $comment);
            $stmt->execute();
            $done = 'Thank you, your review has been saved.';
        } catch (mysqli_sql_exception $ex) {
            error_log($ex->getMessage());
            $error = $ex->getCode() === 1062 // 1062 = duplicate entry
                ? 'You have already reviewed this ride.'
                : 'Could not save your review. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ride review</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", system-ui, sans-serif; background: #fff; color: #16324a; line-height: 1.5; }

        /* Desktop mode (wider than 430px) */
        main { max-width: 720px; margin: 0 auto; padding: 32px 24px; }
        h1 { font-size: 1.75rem; margin-bottom: 20px; }
        .card { background: #F0F8FF; border: 1px solid #d3e6f7; border-radius: 12px; padding: 20px; }
        label { display: block; margin-top: 12px; }
        select, textarea { width: 100%; padding: 10px; font: inherit; border: 1px solid #9bbbd6; border-radius: 8px; background: #fff; }
        button { width: 100%; margin-top: 16px; padding: 12px; font: inherit; font-weight: 600; border: 0; border-radius: 8px; background: #9bd46a; color: #14300a; cursor: pointer; }
        p { font-weight: 600; }
        a { display: inline-block; margin-top: 16px; color: #16324a; }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main { padding: 20px 12px; }
            h1 { font-size: 1.375rem; }
            .card { padding: 14px; }
        }
    </style>
</head>
<body>
    <main>
        <h1>Ride review</h1>
        <div class="card">
            <?php if ($done): ?>
                <p role="status"><?= htmlspecialchars($done) ?></p>
            <?php else: ?>
                <?php if ($error): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
                <?php if ($ride): ?>
                    <form method="post">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token']) ?>">
                        <label for="rating">Rating</label>
                        <select id="rating" name="rating" required>
                            <option value="">Choose a rating</option>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <option><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                        <label for="comment">Comment</label>
                        <textarea id="comment" name="comment" rows="5" maxlength="1000"></textarea>
                        <button type="submit">Submit review</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <a href="tripHistory.php">Back to trip history</a>
        </div>
    </main>
    <?php include 'footer.php'?>
</body>
</html>