<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lai Hin Meng</title>
</head>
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

<body>
    <?php require_once __DIR__ . '/navRole.php'; ?>
    <h1>Lai Hin Meng</h1>

    <h2>1. Personal Information</h2>
    <img src="images/LHM.jpg" alt="Profile photo of Lai Hin Meng" width="200">
    <p><strong>Name:</strong> Lai Hin Meng</p>
    <p><strong>Bio:</strong> Hi, I am Lai Hin Meng and I love video games</p>

    <hr>

    <h2>2. Educational Background</h2>
            <ul>
                <li>
                    <strong>Currently studying Diploma in IT Software Engineering</strong><br>
                    Asia Pacific University (APU)<br>
                </li>
                <li>
                    <strong>Secondary Education</strong><br>
                    SMK Seri Saujana<br>
                </li>
            </ul>


        <hr>

            <h2>3. Hobbies and Interests</h2>
            <ul>
                <li>
                    <strong>Playing video games</strong><br>
                    I enjoy playing video games and achievement hunting completing all of the trophies
                </li>
                <li>
                    <strong></strong><br>
                    
                </li>
                <li>
                    <strong>Listening to Music</strong><br>
                    I enjoy listening to songs from 2010s and new songs that are catchy
                </li>
            </ul>


        <hr>

            <h2>4. Contact Information</h2>
            <p><strong>Email:</strong> <a href="mailto:TP100850@mail.apu.edu.my">TP100850@mail.apu.edu.my</a></p>
    <?php include 'footer.php'?>
</body>
</html>
