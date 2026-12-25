<?php
$fullName = '';
$email = '';
$phoneNumber = '';
$selectedRole = 'STUDENT';
$errorMessage = '';
$loginId = '';

// Get the details from the form after it is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phoneNumber = trim($_POST['phone_number'] ?? '');
    $selectedRole = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    // Check the details before saving them
    if ($fullName === '' || $email === '' || $phoneNumber === '' || $password === '') {
        $errorMessage = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif (!preg_match('/^01[0-9]-[0-9]{8}$/', $phoneNumber)) {
        $errorMessage = 'Enter your phone number in this format: 011-33268380.';
    } elseif (!in_array($selectedRole, ['STUDENT', 'DRIVER'], true)) {
        $errorMessage = 'Please choose User or Driver.';
    } else {
        ob_start();
        require_once __DIR__ . '/dbconn.php';
        ob_end_clean();

        // Get the role ID for User or Driver
        $roleStmt = $conn->prepare('SELECT role_id FROM roles WHERE role_name = ? LIMIT 1');
        $roleStmt->bind_param('s', $selectedRole);
        $roleStmt->execute();
        $role = $roleStmt->get_result()->fetch_assoc();

        if (!$role) {
            $errorMessage = 'That account type is not available.';
        } else {
            // Check if this email is already used
            $emailStmt = $conn->prepare('SELECT account_id FROM accounts WHERE email = ? LIMIT 1');
            $emailStmt->bind_param('s', $email);
            $emailStmt->execute();
            $emailExists = $emailStmt->get_result()->fetch_assoc();

            if ($emailExists) {
                $errorMessage = 'An account with that email already exists.';
            } else {
                // Make the next Login ID using the role prefix
                $prefix = $selectedRole === 'DRIVER' ? 'DR' : 'ST';
                $loginPattern = $prefix . '%';
                $loginStmt = $conn->prepare(
                    'SELECT MAX(CAST(SUBSTRING(login_id, 3) AS UNSIGNED)) AS last_number
                     FROM account_roles WHERE login_id LIKE ?'
                );
                $loginStmt->bind_param('s', $loginPattern);
                $loginStmt->execute();
                $lastLogin = $loginStmt->get_result()->fetch_assoc();
                $loginId = $prefix . str_pad((string) ((int) $lastLogin['last_number'] + 1), 3, '0', STR_PAD_LEFT);

                $accountStatus = 'ACTIVE';
                $conn->begin_transaction();
                try {
                    // Save the account and its Login ID together
                    $accountStmt = $conn->prepare(
                        'INSERT INTO accounts (full_name, email, phone_number, password, account_status)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $accountStmt->bind_param('sssss', $fullName, $email, $phoneNumber, $password, $accountStatus);
                    $accountStmt->execute();
                    $accountId = $conn->insert_id;

                    $accountRoleStmt = $conn->prepare(
                        'INSERT INTO account_roles (account_id, role_id, login_id) VALUES (?, ?, ?)'
                    );
                    $roleId = (int) $role['role_id'];
                    $accountRoleStmt->bind_param('iis', $accountId, $roleId, $loginId);
                    $accountRoleStmt->execute();

                    $conn->commit();
                    // Clear the form after the account is made
                    $fullName = '';
                    $email = '';
                    $phoneNumber = '';
                    $selectedRole = 'STUDENT';
                } catch (mysqli_sql_exception $exception) {
                    // Undo the inserts if something goes wrong
                    $conn->rollback();
                    error_log('Registration database error: ' . $exception->getMessage());
                    $errorMessage = 'Registration failed. Please try again.';
                    $loginId = '';
                }
            }
        }
    }
}
?>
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

        .message {
            margin-bottom: 16px;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.9rem;
        }

        .error {
            border: 1px solid rgba(248, 113, 113, 0.5);
            background-color: rgba(239, 68, 68, 0.16);
            color: #FECACA;
        }

        .success {
            border: 1px solid rgba(82, 183, 136, 0.5);
            background-color: rgba(45, 106, 79, 0.3);
            color: #D8F3DC;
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

        <?php if ($errorMessage !== ''): ?>
            <div class="message error" role="alert"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($loginId !== ''): ?>
            <div class="message success" role="status">
                Registration complete. Your Login ID is
                <strong><?php echo htmlspecialchars($loginId, ENT_QUOTES, 'UTF-8'); ?></strong>.
                <a href="login.php">Sign in</a> with this ID.
            </div>
        <?php endif; ?>

        <form method="post" action="register.php">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" autocomplete="name"
                    value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" autocomplete="email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="phone_number">Phone Number</label>
                <input type="tel" id="phone_number" name="phone_number" autocomplete="tel"
                    placeholder="011-33268380" pattern="01[0-9]-[0-9]{8}"
                    title="Use the format 011-33268380" value="<?php echo htmlspecialchars($phoneNumber, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Register As</label>
                <select id="role" name="role" required>
                    <option value="STUDENT" <?php echo $selectedRole === 'STUDENT' ? 'selected' : ''; ?>>User</option>
                    <option value="DRIVER" <?php echo $selectedRole === 'DRIVER' ? 'selected' : ''; ?>>Driver</option>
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
