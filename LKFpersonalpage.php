<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lai Kah Fatt</title>
    <style>
        body {
            margin: 0;
            background-color: #f5f7fa;
            color: #1f2937;
            font-family: Arial, sans-serif;
        }

        .profile-page {
            max-width: 850px;
            margin: 32px auto;
            padding: 0 20px;
        }

        .profile-page h1 {
            margin-bottom: 24px;
            color: #111827;
            text-align: center;
        }

        .profile-section {
            margin-bottom: 20px;
            padding: 24px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .profile-section h2 {
            margin-top: 0;
            color: #1b5e20;
        }

        .profile-photo {
            width: 180px;
            max-width: 100%;
            border-radius: 8px;
        }

        .profile-section ul {
            padding-left: 22px;
        }

        .profile-section li {
            margin-bottom: 12px;
        }

        .profile-section a {
            color: #1b5e20;
        }

        @media (max-width: 600px) {
            .profile-page {
                margin: 24px auto;
                padding: 0 14px;
            }

            .profile-section {
                padding: 18px;
            }
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/navRole.php'; ?>

    <main class="profile-page">
        <h1>Lai Kah Fatt</h1>

        <section class="profile-section">
            <h2>1. Personal Information</h2>
            <img class="profile-photo" src="images/LKF.jpg" alt="Profile photo of Lai Kah Fatt">
            <p><strong>Name:</strong> Lai Kah Fatt</p>
            <p><strong>Student ID:</strong> TP104829</p>
            <p><strong>Bio:</strong> Hi, I'm Lai Kah Fatt. I enjoy spending my free time reading manga and trying new foods. I also like building random things and listening to music.</p>
        </section>

        <section class="profile-section">
            <h2>2. Educational Background</h2>
            <ul>
                <li>
                    <strong>Bachelor of Science (Honours) in Software Engineering</strong><br>
                    Asia Pacific University of Technology &amp; Innovation (APU)<br>
                    Years Attended: July 2025 - Present
                </li>
                <li>
                    <strong>Secondary Education</strong><br>
                    SMK Pandan Indah
                </li>
            </ul>
        </section>

        <section class="profile-section">
            <h2>3. Hobbies and Interests</h2>
            <ul>
                <li>Playing games</li>
                <li>Listening to music</li>
                <li>Singing</li>
                <li>Building random things</li>
                <li>Trying new foods</li>
                <li>Napping</li>
            </ul>
        </section>

        <section class="profile-section">
            <h2>4. Contact Information</h2>
            <p><strong>Email:</strong> <a href="mailto:TP104829@mail.apu.edu.my">TP104829@mail.apu.edu.my</a></p>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
