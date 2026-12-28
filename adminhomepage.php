<?php
session_start();

// Check whether the user is an admin
if (!isset($_SESSION['role']) ||
    strtolower($_SESSION['role']) != 'admin') {
    http_response_code(403);
    exit("Access denied. Admin only.");
}
$adminName = $_SESSION['name'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Admin Homepage</title>
    <style>
    /*Mobile responsive design*/
    @media screen and (max-width: 430px) {

        /* General page layout */
        body {
            margin: 0;
            padding: 0;
            font-size: 14px;
            width: 100%;
            overflow-x: hidden;
        }

        /* Header */
        header {
            padding: 12px;
            text-align: center;
        }

        header h1 {
            font-size: 22px;
        }

        /* Navigation bar */
        nav {
            display: flex;
            flex-direction: column;
            width: 100%;
            gap: 5px;
        }

        nav a {
            display: block;
            width: 100%;
            padding: 12px 0;
            text-align: center;
            box-sizing: border-box;
        }

        /* Main content */
        main,
        .container,
        .content {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
        }

        /* Headings */
        h1 {
            font-size: 24px;
        }

        h2 {
            font-size: 20px;
        }

        /* Buttons */
        button,
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            font-size: 15px;
            box-sizing: border-box;
        }

        /* Input fields */
        input,
        select,
        textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            box-sizing: border-box;
        }

        /* Tables */
        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 8px;
            font-size: 12px;
            white-space: nowrap;
        }

        /* Footer */
        footer {
            padding: 15px;
            text-align: center;
            font-size: 12px;
        }

        footer a {
            display: block;
            padding: 5px;
        }
    }

        :root {
            --bg-page: #1B4332;
            --bg-header: #264653;
            --bg-card: #FAFAFA;
            --text-light: #FAF7F2;
            --text-dark: #18181B;
            --radius: 16px;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--bg-page);
            font-family: "Segoe UI", Arial, sans-serif;
        }
        .page-shell {
            max-width: 1200px;
            margin: auto;
            padding: 24px 20px 40px;
        }
        /* Welcome section */
        .hero-card {
            background-color: var(--bg-header);
            color: var(--text-light);
            border-radius: var(--radius);
            padding: 30px;
            margin-bottom: 24px;
        }
        .hero-card h1 {
            margin: 0 0 8px;
            font-size: 2rem;
        }
        .hero-card p {
            margin: 0;
            opacity: 0.8;
        }
        /* Statistics */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-top: 24px;
        }
        .stat-box {
            background: rgba(250,247,242,0.1);
            border: 1px solid rgba(250,247,242,0.2);
            padding: 18px;
            border-radius: 12px;
        }
        .stat-title {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
        }
        /* Management section */
        .section-title {
            color: var(--text-light);
            font-size: 1.4rem;
            margin: 0 0 16px;
        }
        .management-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        .management-card {
            background-color: var(--bg-card);
            color: var(--text-dark);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .management-card h2 {
            margin: 0 0 10px;
            font-size: 1.2rem;
        }
        .management-card p {
            color: #52525B;
            font-size: 0.9rem;
            min-height: 42px;
        }
        .management-card a {
            display: inline-block;
            background-color: #264653;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 8px;
            margin-top: 10px;
        }
        .management-card a:hover {
            background-color: #1B4332;
        }
        /* System overview */
        .overview-card {
            background-color: var(--bg-card);
            border-radius: var(--radius);
            padding: 24px;
            color: var(--text-dark);
        }
        @media (max-width: 600px) {
            .stats-grid,
            .management-grid {
                grid-template-columns: 1fr;
            }
            .hero-card {
                padding: 22px;
            }
            .hero-card h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <?php require_once __DIR__ . '/navRole.php'; ?>
    <?php require_once __DIR__ . '/stats.php'; ?>
    <main class="page-shell">
        <!-- Welcome section -->
        <section class="hero-card">
            <h1>
                Welcome, <?php
                echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8');
                ?>!
            </h1>
            <p>
                Admin Dashboard - GreenCommute Achievement System
            </p>
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-title">
                        Total Members
                    </div>
                    <div class="stat-value">
                        <?= (int) $stats['members'] ?>
                    </div>
                </div>
                <div class="stat-box">
                    <div class="stat-title">
                        Total Achievements
                    </div>
                    <div class="stat-value">
                        <?= (int) $stats['achievements'] ?>
                    </div>
                </div>
            </div>
        </section>
        <!-- Management section -->
        <h2 class="section-title">
            System Management
        </h2>
        <section class="management-grid">
            <!-- Members -->
            <article class="management-card">
                <h2>Manage Members</h2>
                <p>
                    View member information, update member
                    details and delete member accounts.
                </p>
                <a href="members.php">
                    Manage Members
                </a>
            </article>
            <!-- Achievements -->
            <article class="management-card">
                <h2>Manage Achievements</h2>
                <p>
                    Create new achievements, update existing
                    achievements and remove achievements.
                </p>
                <a href="viewAchievements.php">
                    Manage Achievements
                </a>
            </article>
        </section>
        <!-- System overview -->
        <h2 class="section-title">
            System Overview
        </h2>
        <section class="overview-card">
            <h2>GreenCommute Impact</h2>
            <p>
                View the overall environmental impact
                generated by all members using GreenCommute.
            </p>

            <p>
                Total CO2 Saved: <?= number_format((float) $stats['co2'], 2) ?> kg
            </p>

            <p>
                Total Congestion Time Saved: <?= number_format((float) $stats['minutes'], 1) ?> minutes
            </p>
        </section>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>