<?php
session_start();

require_once 'dbconn.php';

// Check whether the user logged in
if (!isset($_SESSION['account_id'])) {
    header("Location: login.php");
    exit();
}

$accountId = (int) $_SESSION['account_id'];

//Get all achievements and check whether user has earned them
$stmt = $conn->prepare(
    "SELECT
        a.achievement_id,
        a.achievement_name,
        a.achievement_description,
        a.points_reward,
        ua.awarded_at,
        ua.user_achievement_id
    FROM achievements a
    LEFT JOIN user_achievements ua
        ON a.achievement_id = ua.achievement_id
        AND ua.account_id = ?
    ORDER BY
        (ua.user_achievement_id IS NOT NULL) DESC,
        a.achievement_id ASC"
);

$stmt->bind_param("i", $accountId);
$stmt->execute();

$result = $stmt->get_result();
$achievements = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();
?>

<?php include 'navRole.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Achievements</title>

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
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
        }

        h1 {
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }

        .achievement-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
            max-width: 1100px;
            margin: auto;
        }

        .achievement-card {
            background-color: white;
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: 0.3s;
        }

        /*Unlocked achievements*/
        .unlocked {
            border: 2px solid #f1c40f;
            background: linear-gradient(135deg, #fff9db, #ffffff);
            opacity: 1;
        }

        .unlocked .achievement-icon {
            filter: none;
            opacity: 1;
        }

        /*Locked achievements*/
        .locked {
            filter: grayscale(100%);
            opacity: 0.45;
            background-color: #d5d5d5;
            border: 2px solid #aaa;
        }

        .achievement-icon {
            font-size: 45px;
            margin-bottom: 10px;
        }

        .achievement-card h2 {
            font-size: 20px;
            margin-bottom: 10px;
        }

        .achievement-card p {
            color: #555;
            font-size: 14px;
            line-height: 1.5;
        }

        .points {
            font-weight: bold;
            color: #d69e00;
        }

        .status {
            font-weight: bold;
            margin-top: 15px;
        }

        .unlocked .status {
            color: #16803c;
        }

        .locked .status {
            color: #555;
        }

        .award-date {
            font-size: 12px;
            color: #16803c;
            margin-top: 10px;
        }
    </style>
</head>

<body>

    <h1>My Achievements</h1>

    <p class="subtitle">
        Complete rides and activities to unlock achievements and points!
    </p>

    <div class="achievement-container">

        <?php foreach ($achievements as $achievement): ?>

            <?php
                $isUnlocked = !empty($achievement['user_achievement_id']);
            ?>

            <div class="achievement-card
                <?= $isUnlocked ? 'unlocked' : 'locked' ?>">

                <div class="achievement-icon">
                    <?= $isUnlocked ? '🏆' : '🔒' ?>
                </div>

                <h2>
                    <?= htmlspecialchars($achievement['achievement_name']) ?>
                </h2>

                <p>
                    <?= htmlspecialchars($achievement['achievement_description']) ?>
                </p>

                <p class="points">
                    <?= (int)$achievement['points_reward'] ?> Points
                </p>

                <?php if ($isUnlocked): ?>

                    <div class="status">
                        ✓ UNLOCKED
                    </div>

                    <div class="award-date">
                        Awarded on:
                        <?= date('d M Y', strtotime($achievement['awarded_at'])) ?>
                    </div>

                <?php else: ?>

                    <div class="status">
                        🔒 LOCKED
                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </div>

    <?php include 'footer.php'; ?>

</body>
</html>