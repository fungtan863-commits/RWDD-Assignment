<?php
session_start();
require_once 'dbconn.php';

$total_rides = 0;
$total_co2 = 0.0;
$total_users = 0.0;

if ($conn) {
    $stats_sql = "SELECT
                      COUNT(*) AS total_rides,
                      COALESCE(SUM(co2_saved_kg), 0) AS total_co2
                  FROM ride_verifications
                  WHERE verification_status = 'VERIFIED'";
    if ($res = mysqli_query($conn, $stats_sql)) {
        $row = mysqli_fetch_assoc($res);
        $total_rides = (int) ($row['total_rides'] ?? 0);
        $total_co2 = (float) ($row['total_co2'] ?? 0);
        mysqli_free_result($res);
    }

    $users_sql = "SELECT COUNT(*) AS total_users FROM accounts WHERE account_status = 'ACTIVE'";
    if ($res = mysqli_query($conn, $users_sql)) {
        $row = mysqli_fetch_assoc($res);
        $total_users = (int) ($row['total_users'] ?? 0);
        mysqli_free_result($res);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - GreenCommute APU</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Verdana, Geneva, Tahoma, sans-serif;
        }
        body {
            margin: 0;
            background: #f4f7f5;
            color: #1f2933;
        }
        .hero {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: #fff;
            text-align: center;
            padding: 64px 20px;
        }
        .hero h1 {
            margin: 0 0 12px;
            font-size: 2.2rem;
        }
        .hero p {
            max-width: 640px;
            margin: 0 auto 24px;
            line-height: 1.6;
            font-size: 1.05rem;
        }
        .btn-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.95rem;
        }
        .btn-primary {
            background: #ffffff;
            color: #1b5e20;
        }
        .btn-secondary {
            border: 2px solid #ffffff;
            color: #ffffff;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        .stats-grid, .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .card {
            background: #ffffff;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            text-align: center;
        }
        .card h3 {
            margin-top: 0;
            color: #2e7d32;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #1b5e20;
            margin: 8px 0;
        }
        h2.section-title {
            text-align: center;
            margin-bottom: 8px;
        }
        .section-sub {
            text-align: center;
            color: #52606d;
            margin-top: 0;
        }
    </style>
</head>
<body>
    <?php
    if (file_exists('header.php')) {
        include 'header.php';
    }
    if (file_exists('navGuest.php')) {
        include 'navGuest.php';
    }
    ?>

    <section class="hero">
        <h1>GreenCommute APU</h1>
        <p>
            Campus sustainable transport and LRT station share logger.
            Share rides with fellow students, verify your eco-friendly trips,
            and earn green points toward campus rewards.
        </p>
        <div class="btn-group">
            <a href="login.php" class="btn btn-primary">Log In</a>
            <a href="#how-it-works" class="btn btn-secondary">How It Works</a>
        </div>
    </section>

    <div class="container">
        <h2 class="section-title">Live Campus Impact</h2>
        <p class="section-sub">Aggregated data from verified trips in our system</p>
        <div class="stats-grid">
            <div class="card">
                <div class="stat-number"><?php echo number_format($total_rides); ?></div>
                <div>Verified Rides</div>
            </div>
            <div class="card">
                <div class="stat-number"><?php echo number_format($total_co2, 2); ?> kg</div>
                <div>CO₂ Emissions Saved</div>
            </div>
            <div class="card">
                <div class="stat-number"><?php echo number_format($total_users); ?></div>
                <div>Active Members</div>
            </div>
        </div>
    </div>

    <div class="container" id="how-it-works">
        <h2 class="section-title">How It Works</h2>
        <p class="section-sub">Three simple steps to greener campus travel</p>
        <div class="features-grid">
            <div class="card">
                <h3>1. Share or Join a Ride</h3>
                <p>Commuters request rides from nearby LRT stations like Bukit Jalil or Sri Petaling to APU Campus.</p>
            </div>
            <div class="card">
                <h3>2. Trip Verification</h3>
                <p>A Transport Verifier reviews completed trips and confirms CO₂ savings and passenger counts.</p>
            </div>
            <div class="card">
                <h3>3. Earn Green Points</h3>
                <p>Verified trips award points into the user ledger, ready to redeem for campus vouchers and achievements.</p>
            </div>
        </div>
    </div>

    <?php
    if ($conn) {
        mysqli_close($conn);
    }
    if (file_exists('footer.php')) {
        include 'footer.php';
    }
    ?>
</body>
</html>