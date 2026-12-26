<?php
require_once __DIR__ . '/navRole.php'; 
// session_start();

// Only a logged-in user can see this page, and only their own data.
if (empty($_SESSION['account_id'])) {
    http_response_code(401);
    exit('Please log in to see this page.');
}
$accountId = (int) $_SESSION['account_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My total savings</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Segoe UI", system-ui, sans-serif;
            background: #ffffff;
            color: #16324a;
            line-height: 1.5;
        }

        /* Desktop mode (wider than 430px) */
        main {
            max-width: 720px;
            margin: 0 auto;
            padding: 32px 24px;
        }

        h1 {
            font-size: 1.75rem;
            margin-bottom: 20px;
        }

        .filter {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }

        .filter label {
            display: grid;
            gap: 4px;
        }

        .filter select {
            min-width: 160px;
            padding: 8px;
            font: inherit;
            border: 1px solid #9bbbd6;
            border-radius: 8px;
            background: #ffffff;
            color: inherit;
        }

        .totals {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .card {
            padding: 20px;
            background: #F0F8FF;
            border: 1px solid #d3e6f7;
            border-radius: 12px;
        }

        .card dt {
            color: #4a6478;
        }

        .card dd {
            font-size: 2rem;
            font-weight: 600;
        }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main {
                padding: 20px 12px;
            }

            h1 {
                font-size: 1.375rem;
            }

            .filter label {
                flex: 1;
            }

            .filter select {
                width: 100%;
                min-width: 0;
            }

            .totals {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .card {
                padding: 14px 16px;
            }

            .card dd {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<?php
include 'navRole.php';
// 0 means "all". Anything that is not a sensible number is treated as 0.
$month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]) ?: 0;
$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]) ?: 0;
$years = [];

$totals = null;
$error = '';

try {
    require_once __DIR__ . '/dbconn.php';

    // Years that have rides or points for this account.
    $stmt = $conn->prepare(
        "SELECT YEAR(destination_reached_at) AS y
           FROM ride_requests
          WHERE ride_status = 'COMPLETED'
            AND destination_reached_at IS NOT NULL
            AND (commuter_account_id = ? OR driver_account_id = ?)
          UNION
         SELECT YEAR(transaction_date)
           FROM points_transactions
          WHERE account_id = ? AND points_change > 0
          ORDER BY y DESC"
    );
    $stmt->bind_param('iii', $accountId, $accountId, $accountId);
    $stmt->execute();
    $years = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'y');
    $stmt->close();

    // Keep the chosen year in the list even if it has no records.
    if ($year && !in_array($year, $years)) {
        $years[] = $year;
        rsort($years);
    }

    // Distance counts completed rides as driver or commuter.
    // CO2 and congestion count only verified rides.
    // Points count only points earned, not points spent on vouchers.
    $stmt = $conn->prepare(
        "SELECT
            COALESCE(SUM(r.distance_km), 0) AS distance,
            COALESCE(SUM(v.co2_saved_kg), 0) AS co2,
            COALESCE(SUM(v.congestion_saved_minutes), 0) AS congestion,
            (SELECT COALESCE(SUM(points_change), 0)
               FROM points_transactions
              WHERE account_id = ? AND points_change > 0
                AND (? = 0 OR MONTH(transaction_date) = ?)
                AND (? = 0 OR YEAR(transaction_date) = ?)) AS points
           FROM ride_requests r
           LEFT JOIN ride_verifications v
             ON v.ride_id = r.ride_id AND v.verification_status = 'VERIFIED'
          WHERE r.ride_status = 'COMPLETED'
            AND (r.commuter_account_id = ? OR r.driver_account_id = ?)
            AND (? = 0 OR MONTH(r.destination_reached_at) = ?)
            AND (? = 0 OR YEAR(r.destination_reached_at) = ?)"
    );
    $stmt->bind_param(
        'iiiiiiiiiii',
        $accountId, $month, $month, $year, $year,
        $accountId, $accountId, $month, $month, $year, $year
    );
    $stmt->execute();
    $totals = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = 'Could not load your totals. Check that MySQL is running and the "assignment" database is imported.';
}
?>
    <main>
        <h1>My total savings</h1>

        <form class="filter" method="get">
            <label>
                Month
                <select name="month">
                    <option value="0">All months</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>
                Year
                <select name="year">
                    <option value="0">All years</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?= (int) $y ?>" <?= (int) $y === $year ? 'selected' : '' ?>><?= (int) $y ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button type="submit">Show</button></noscript>
        </form>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <dl class="totals">
                <div class="card">
                    <dt>Distance travelled</dt>
                    <dd><?= number_format((float) $totals['distance'], 1) ?> km</dd>
                </div>
                <div class="card">
                    <dt>CO2 saved</dt>
                    <dd><?= number_format((float) $totals['co2'], 2) ?> kg</dd>
                </div>
                <div class="card">
                    <dt>Congestion saved</dt>
                    <dd><?= number_format((float) $totals['congestion']) ?> min</dd>
                </div>
                <div class="card">
                    <dt>Points awarded</dt>
                    <dd><?= number_format((int) $totals['points']) ?></dd>
                </div>
            </dl>
        <?php endif; ?>
    </main>

    <script>
        // Reload the totals as soon as a drop-down changes.
        document.querySelectorAll('.filter select').forEach(function (select) {
            select.addEventListener('change', function () {
                select.form.submit();
            });
        });
    </script>
    <?php include 'footer.php'?>
</body>
</html>
