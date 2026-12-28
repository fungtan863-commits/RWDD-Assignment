<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background-color: #f5f7fa;
            color: #1f2937;
            padding: 40px 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            text-align: center;
        }

        h1 {
            font-size: 2rem;
            margin-bottom: 32px;
            color: #111827;
        }

        /* 4 pictures in 1 row by default (>= 430px) */
        .team-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }

        .member-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: inherit;
            background-color: #ffffff;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            cursor: pointer;
        }

        .member-card:hover,
        .member-card:focus {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            outline: none;
        }

        .member-photo {
            width: 100%;
            aspect-ratio: 3 / 4;
            object-fit: cover;
            object-position: top center;
            border-radius: 8px;
            margin-bottom: 14px;
            display: block;
            background-color: #e5e7eb;
        }

        .member-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 4px;
        }

        .member-id {
            font-size: 0.95rem;
            color: #6b7280;
        }

        /* Under 430px: 2 rows, 2 pictures per row */
        @media (max-width: 429px) {
            body {
                padding: 24px 12px;
            }

            h1 {
                font-size: 1.5rem;
                margin-bottom: 20px;
            }

            .team-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }

            .member-card {
                padding: 10px;
                border-radius: 10px;
            }

            .member-photo {
                margin-bottom: 10px;
            }

            .member-name {
                font-size: 0.95rem;
            }

            .member-id {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navRole.php'; ?>
    <main class="container">
        <h1>About Us</h1>
        <section class="team-grid" aria-label="Team Members">
            <a class="member-card" href="TXFpersonalpage.php">
                <img class="member-photo" src="images/TXF.png" alt="name1">
                <span class="member-name">Tan Xuan Fung</span>
                <span class="member-id">TP103111</span>
            </a>

            <a class="member-card" href="NBJXpersonalpage.php">
                <img class="member-photo" src="images/NBJX.jpg" alt="name2">
                <span class="member-name">Nicholas Beh Jit Xiang</span>
                <span class="member-id">TP091506</span>
            </a>

            <a class="member-card" href="LKFpersonalpage.php">
                <img class="member-photo" src="images/LKF.jpg" alt="name3">
                <span class="member-name">Lai Kah Fatt</span>
                <span class="member-id">TP104829</span>
            </a>

            <a class="member-card" href="LHMpersonalpage.php">
                <img class="member-photo" src="images/LHM.png" alt="name4">
                <span class="member-name">Lai Hin Meng</span>
                <span class="member-id">TP100850</span>
            </a>
        </section>
    </main>
    <?php include 'footer.php'?>
</body>
</html>