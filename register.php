<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — APU GreenCommute</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background-color: #0F172A;
            color: #FAF7F2;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .register-card {
            width: 100%;
            max-width: 440px;
            padding: 32px 26px 28px;
            border: 1px solid rgba(250, 247, 242, 0.1);
            border-radius: 16px;
            background-color: #264653;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.38);
        }

        .logo {
            display: block;
            width: 100%;
            max-width: 320px;
            height: auto;
            margin: 0 auto 22px;
            border-radius: 10px;
        }

        h1,
        .subtitle {
            text-align: center;
        }

        h1 {
            margin: 0 0 6px;
            font-size: 1.5rem;
        }

        .subtitle {
            margin: 0 0 24px;
            color: rgba(250, 247, 242, 0.78);
            font-size: 0.92rem;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        input,
        select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid rgba(250, 247, 242, 0.2);
            border-radius: 10px;
            outline: none;
            background-color: rgba(15, 23, 42, 0.42);
            color: #FAF7F2;
            font: inherit;
        }

        input:focus,
        select:focus {
            border-color: #52B788;
            box-shadow: 0 0 0 3px rgba(82, 183, 136, 0.22);
        }

        select option {
            background-color: #264653;
        }

        .btn-submit {
            width: 100%;
            margin-top: 6px;
            padding: 13px 16px;
            border: 0;
            border-radius: 10px;
            background-color: #2D6A4F;
            color: #FFFFFF;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-submit:hover {
            background-color: #40916C;
        }

        .login-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid rgba(250, 247, 242, 0.12);
            color: rgba(250, 247, 242, 0.78);
            text-align: center;
            font-size: 0.85rem;
        }

        .login-footer a {
            color: #B7E4C7;
        }

        @media (min-width: 480px) {
            .register-card {
                padding: 36px 34px 30px;
            }
        }
    </style>
</head>
<body>
    <main class="register-card">
        <img src="images/logo.png" alt="APU GreenCommute Logo" class="logo">

        <h1>Create an Account</h1>
        <p class="subtitle">Register to join APU GreenCommute</p>

        <form method="post" action="register.php">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" autocomplete="name" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="role">Register As</label>
                <select id="role" name="role" required>
                    <option value="STUDENT">User</option>
                    <option value="DRIVER">Driver</option>
                </select>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-submit">Register</button>
        </form>

        <footer class="login-footer">
            Already have an account? <a href="login.php">Sign In</a>
        </footer>
    </main>
</body>
</html>
