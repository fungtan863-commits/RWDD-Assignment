<?php
$fullName = '';
$email = '';
$phoneNumber = '';
$carBrand = '';
$carModel = '';
$carColor = '';
$licensePlate = '';
$seatCapacity = 0;
$errorMessage = '';
$loginId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phoneNumber = trim($_POST['phone_number'] ?? '');
    $carBrand = trim($_POST['car_brand'] ?? '');
    $carModel = trim($_POST['car_model'] ?? '');
    $carColor = trim($_POST['car_color'] ?? '');
    $licensePlate = strtoupper(trim($_POST['license_plate'] ?? ''));
    $seatCapacity = (int) ($_POST['seat_capacity'] ?? 0);
    $password = $_POST['password'] ?? '';

    // Check the details before saving them
    if (
        $fullName === '' || $email === '' || $phoneNumber === '' || $password === ''
        || $carBrand === '' || $carModel === '' || $carColor === '' || $licensePlate === ''
        || $seatCapacity < 1
    ) {
        $errorMessage = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address.';
    } elseif (!preg_match('/^01[0-9]-[0-9]{8}$/', $phoneNumber)) {
        $errorMessage = 'Enter your phone number in this format: 011-XXXXXXXX.';
    } else {
        ob_start();
        require_once __DIR__ . '/dbconn.php';
        ob_end_clean();

        // Get the role ID for a driver
        $roleName = 'DRIVER';
        $roleStmt = $conn->prepare('SELECT role_id FROM roles WHERE role_name = ? LIMIT 1');
        $roleStmt->bind_param('s', $roleName);
        $roleStmt->execute();
        $role = $roleStmt->get_result()->fetch_assoc();

        if (!$role) {
            $errorMessage = 'The driver account type is not available.';
        } else {
            // Check if this email or plate is already used
            $emailStmt = $conn->prepare('SELECT account_id FROM accounts WHERE email = ? LIMIT 1');
            $emailStmt->bind_param('s', $email);
            $emailStmt->execute();
            $emailExists = $emailStmt->get_result()->fetch_assoc();

            $plateStmt = $conn->prepare('SELECT vehicle_id FROM vehicles WHERE license_plate = ? LIMIT 1');
            $plateStmt->bind_param('s', $licensePlate);
            $plateStmt->execute();
            $plateExists = $plateStmt->get_result()->fetch_assoc();

            if ($emailExists) {
                $errorMessage = 'An account with that email already exists.';
            } elseif ($plateExists) {
                $errorMessage = 'That car plate is already registered.';
            } else {
                // Make the next driver Login ID
                $loginStmt = $conn->prepare(
                    "SELECT MAX(CAST(SUBSTRING(login_id, 3) AS UNSIGNED)) AS last_number
                     FROM account_roles WHERE login_id LIKE 'DR%'"
                );
                $loginStmt->execute();
                $lastLogin = $loginStmt->get_result()->fetch_assoc();
                $loginId = 'DR' . str_pad((string) ((int) $lastLogin['last_number'] + 1), 3, '0', STR_PAD_LEFT);

                $accountStatus = 'ACTIVE';
                $vehicleStatus = 'INACTIVE';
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

                    // Save the driver profile as pending
                    $profileStmt = $conn->prepare(
                        "INSERT INTO driver_profiles
                            (account_id, registration_date, verification_status, approved_by, approved_at)
                         VALUES (?, NOW(), 'PENDING', NULL, NULL)"
                    );
                    $profileStmt->bind_param('i', $accountId);
                    $profileStmt->execute();

                    // Save the vehicle as inactive until it is approved
                    $vehicleStmt = $conn->prepare(
                        "INSERT INTO vehicles
                            (driver_account_id, car_brand, car_model, car_color, license_plate,
                             seat_capacity, vehicle_status, registered_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
                    );
                    $vehicleStmt->bind_param(
                        'issssis',
                        $accountId,
                        $carBrand,
                        $carModel,
                        $carColor,
                        $licensePlate,
                        $seatCapacity,
                        $vehicleStatus
                    );
                    $vehicleStmt->execute();

                    $conn->commit();
                    $fullName = '';
                    $email = '';
                    $phoneNumber = '';
                    $carBrand = '';
                    $carModel = '';
                    $carColor = '';
                    $licensePlate = '';
                    $seatCapacity = 0;
                } catch (mysqli_sql_exception $exception) {
                    // Undo the inserts if something goes wrong
                    $conn->rollback();
                    error_log('Driver registration database error: ' . $exception->getMessage());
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
    <title>Driver Register — APU GreenCommute</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: block;
            padding: 24px 16px;
            background-color: #0F172A;
            color: #FAF7F2;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .guest-navigation {
            max-width: 1100px;
            margin: 0 auto;
            text-align: center;
        }

        .guest-navigation a {
            color: #B7E4C7;
        }

        .register-card {
            width: 100%;
            max-width: 500px;
            margin: 24px auto;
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

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid rgba(250, 247, 242, 0.2);
            border-radius: 10px;
            outline: none;
            background-color: rgba(15, 23, 42, 0.42);
            color: #FAF7F2;
            font: inherit;
        }

        input:focus {
            border-color: #52B788;
            box-shadow: 0 0 0 3px rgba(82, 183, 136, 0.22);
        }

        .btn-submit,
        .btn-back {
            display: block;
            width: 100%;
            padding: 13px 16px;
            border-radius: 10px;
            font: inherit;
            font-weight: 600;
            text-align: center;
        }

        .btn-submit {
            margin-top: 6px;
            border: 0;
            background-color: #2D6A4F;
            color: #FFFFFF;
            cursor: pointer;
        }

        .btn-submit:hover {
            background-color: #40916C;
        }

        .btn-back {
            margin-top: 12px;
            border: 1px solid #52B788;
            color: #FAF7F2;
            text-decoration: none;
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
    <div class="guest-navigation">
        <?php include __DIR__ . '/navGuest.php'; ?>
    </div>

    <main class="register-card">
        <img src="images/logo.png" alt="APU GreenCommute Logo" class="logo">

        <h1>Driver Registration</h1>
        <p class="subtitle">Your driver profile will need admin approval before you can sign in.</p>

        <?php if ($errorMessage !== ''): ?>
            <div class="message error" role="alert"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if ($loginId !== ''): ?>
            <div class="message success" role="status">
                Your status is pending. Please check back later.
                Your Login ID is <strong><?php echo htmlspecialchars($loginId, ENT_QUOTES, 'UTF-8'); ?></strong>.
            </div>
        <?php endif; ?>

        <form method="post" action="RegisterDR.php">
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
                    placeholder="011-XXXXXXXX" pattern="01[0-9]-[0-9]{8}"
                    title="Use the format 011-XXXXXXXX"
                    value="<?php echo htmlspecialchars($phoneNumber, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="car_brand">Car Brand</label>
                <input type="text" id="car_brand" name="car_brand"
                    value="<?php echo htmlspecialchars($carBrand, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="car_model">Car Model</label>
                <input type="text" id="car_model" name="car_model"
                    value="<?php echo htmlspecialchars($carModel, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="car_color">Car Color</label>
                <input type="text" id="car_color" name="car_color"
                    value="<?php echo htmlspecialchars($carColor, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="license_plate">Car Plate Number</label>
                <input type="text" id="license_plate" name="license_plate" maxlength="20"
                    value="<?php echo htmlspecialchars($licensePlate, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="form-group">
                <label for="seat_capacity">Seat Capacity</label>
                <input type="number" id="seat_capacity" name="seat_capacity" min="1"
                    value="<?php echo $seatCapacity > 0 ? $seatCapacity : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-submit">Register as Driver</button>
        </form>

        <a class="btn-back" href="register.php">Back to User Registration</a>
        <footer class="login-footer">
            Already have an account? <a href="login.php">Sign In</a>
        </footer>
    </main>
</body>
</html>
