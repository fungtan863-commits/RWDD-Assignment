<?php
session_start();

// Only a logged-in user can see this page, and only their own data.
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My achievements</title>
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

        .card-list {
            list-style: none;
            display: grid;
            gap: 16px;
        }

        .card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 16px;
            background: #F0F8FF;
            border: 1px solid #d3e6f7;
            border-radius: 12px;
        }

        .card img {
            flex-shrink: 0;
            width: 140px;
            height: 140px;
            object-fit: cover;
            border-radius: 8px;
        }

        .details {
            min-width: 0;
        }

        .details h2 {
            font-size: 1.25rem;
        }

        .details p {
            margin: 4px 0 8px;
        }

        .details .points {
            display: block;
        }

        .details time {
            font-size: 0.875rem;
            color: #4a6478;
        }

        /* Mobile view (430px and below) */
        @media (max-width: 430px) {
            main {
                padding: 20px 12px;
            }

            h1 {
                font-size: 1.375rem;
            }

            .card {
                gap: 12px;
                padding: 12px;
            }

            .card img {
                width: 88px;
                height: 88px;
            }

            .details h2 {
                font-size: 1rem;
            }

            .details p,
            .details .points {
                font-size: 0.875rem;
            }

            .details time {
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
<?php
include 'navRole.php';
$achievements = [];
$error = '';

try {
    require_once __DIR__ . '/dbconn.php';

    $stmt = $conn->prepare(
        'SELECT a.achievement_name, a.achievement_description, a.points_reward, ua.awarded_at
           FROM user_achievements ua
           JOIN achievements a ON a.achievement_id = ua.achievement_id
          WHERE ua.account_id = ?
          ORDER BY ua.awarded_at DESC'
    );
    


    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $achievements = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $error = 'Could not load achievements. Check that MySQL is running and the "assignment" database is imported.';
}
?>
    <main>
        <h1>My achievements</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= e($error) ?></p>
        <?php elseif (empty($achievements)): ?>
            <p>No achievements yet. Complete your first shared ride to earn one.</p>
        <?php else: ?>
            <ul class="card-list">
                <?php foreach ($achievements as $row): ?>
                    <?php $awarded = new DateTime($row['awarded_at']); ?>
                    <li class="card">
                        <img src="images/achivement.png" alt="">
                        <div class="details">
                            <h2><?= e($row['achievement_name']) ?></h2>
                            <p><?= e($row['achievement_description']) ?></p>
                            <strong class="points"><?= (int) $row['points_reward'] ?> points rewarded</strong>
                            <time datetime="<?= $awarded->format('Y-m-d\TH:i') ?>">
                                Awarded on <?= $awarded->format('j F Y, g:i A') ?>
                            </time>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
    <?php include 'footer.php';?>
</body>
</html>