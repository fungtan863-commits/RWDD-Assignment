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