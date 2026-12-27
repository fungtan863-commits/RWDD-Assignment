<?php
// Check if the user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['account_id'])) {
    header('Location: login.php');
    exit;
}

// Get the account ID and role from the session
$accountId = (int) $_SESSION['account_id'];
$activeRole = strtoupper(trim($_SESSION['active_role'] ?? $_SESSION['role'] ?? ''));
$_SESSION['profile_token'] ??= bin2hex(random_bytes(16));

ob_start();
require_once __DIR__ . '/dbconn.php';
ob_end_clean();

$errorMessage = '';
$successMessage = '';

// Check the form after it is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['profile_token'], $_POST['token'] ?? '')) {
        $errorMessage = 'Your session expired. Please try again.';
    } elseif (($_POST['action'] ?? '') === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Check the current password before changing it
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $errorMessage = 'Please fill in all password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMessage = 'The new passwords do not match.';
        } else {
            $passwordStmt = $conn->prepare('SELECT password FROM accounts WHERE account_id = ?');
            $passwordStmt->bind_param('i', $accountId);
            $passwordStmt->execute();
            $savedPassword = $passwordStmt->get_result()->fetch_assoc();

            if (!$savedPassword || $currentPassword !== $savedPassword['password']) {
                $errorMessage = 'Your current password is incorrect.';
            } else {
                $updatePassword = $conn->prepare('UPDATE accounts SET password = ? WHERE account_id = ?');
                $updatePassword->bind_param('si', $newPassword, $accountId);
                $updatePassword->execute();
                $successMessage = 'Your password has been changed.';
            }
        }
    } elseif ($activeRole === 'DRIVER') {
        $rideId = (int) ($_POST['ride_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $updateRide = null;

        // Set the ride to the next status
        if ($action === 'accept') {
            $activeRideCheck = $conn->prepare(
                "SELECT ride_id FROM ride_requests
                 WHERE driver_account_id = ? AND ride_status IN ('AWAITING', 'DRIVING')
                 LIMIT 1"
            );
            $activeRideCheck->bind_param('i', $accountId);
            $activeRideCheck->execute();

            if ($activeRideCheck->get_result()->fetch_assoc()) {
                $errorMessage = 'Finish your current ride before accepting another request.';
            } else {
                $vehicleStmt = $conn->prepare(
                    "SELECT vehicle_id FROM vehicles
                     WHERE driver_account_id = ? AND vehicle_status = 'ACTIVE'
                     LIMIT 1"
                );
                $vehicleStmt->bind_param('i', $accountId);
                $vehicleStmt->execute();
                $vehicle = $vehicleStmt->get_result()->fetch_assoc();

                if (!$vehicle) {
                    $errorMessage = 'You need an active vehicle before accepting a ride.';
                } else {
                    $updateRide = $conn->prepare(
                        "UPDATE ride_requests
                         SET driver_account_id = ?, vehicle_id = ?, ride_status = 'AWAITING',
                             driver_accepted_at = NOW()
                         WHERE ride_id = ? AND ride_status = 'REQUESTING'
                           AND driver_account_id IS NULL"
                    );
                    $vehicleId = (int) $vehicle['vehicle_id'];
                    $updateRide->bind_param('iii', $accountId, $vehicleId, $rideId);
                }
            }
        } elseif ($action === 'pickup') {
            $updateRide = $conn->prepare(
                "UPDATE ride_requests SET ride_status = 'DRIVING', driver_arrived_at = NOW()
                 WHERE ride_id = ? AND driver_account_id = ? AND ride_status = 'AWAITING'"
            );
            $updateRide->bind_param('ii', $rideId, $accountId);
        } elseif ($action === 'complete') {
            $updateRide = $conn->prepare(
                "UPDATE ride_requests SET ride_status = 'COMPLETED', destination_reached_at = NOW()
                 WHERE ride_id = ? AND driver_account_id = ? AND ride_status = 'DRIVING'"
            );
            $updateRide->bind_param('ii', $rideId, $accountId);
        } else {
            $errorMessage = 'Invalid ride action.';
        }

        if ($updateRide) {
            $updateRide->execute();
            if ($updateRide->affected_rows === 1) {
                $successMessage = 'Ride status updated.';
            } else {
                $errorMessage = 'The ride status has changed. Please refresh the page.';
            }
        }
    } else {
        $errorMessage = 'This action is only available to drivers.';
    }
}

// Get this user's profile details
$accountStmt = $conn->prepare('SELECT full_name, email FROM accounts WHERE account_id = ?');
$accountStmt->bind_param('i', $accountId);
$accountStmt->execute();
$account = $accountStmt->get_result()->fetch_assoc();

$activeRide = null;
$rideRequests = [];
if ($activeRole === 'DRIVER') {
    // Get the driver's active ride first
    $activeRideStmt = $conn->prepare(
        "SELECT r.ride_id, r.pickup_location, r.destination, r.passenger_count,
                r.ride_status, a.full_name AS commuter_name
         FROM ride_requests r
         INNER JOIN accounts a ON a.account_id = r.commuter_account_id
         WHERE r.driver_account_id = ? AND r.ride_status IN ('AWAITING', 'DRIVING')
         ORDER BY r.ride_id DESC LIMIT 1"
    );
    $activeRideStmt->bind_param('i', $accountId);
    $activeRideStmt->execute();
    $activeRide = $activeRideStmt->get_result()->fetch_assoc();

    if (!$activeRide) {
        $requestsStmt = $conn->prepare(
            "SELECT r.ride_id, r.pickup_location, r.destination, r.passenger_count,
                    r.requested_at, a.full_name AS commuter_name
             FROM ride_requests r
             INNER JOIN accounts a ON a.account_id = r.commuter_account_id
             WHERE r.ride_status = 'REQUESTING' AND r.driver_account_id IS NULL
             ORDER BY r.requested_at"
        );
        $requestsStmt->execute();
        $rideRequests = $requestsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

require_once __DIR__ . '/navRole.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — APU GreenCommute</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #0F172A;
            color: #FAF7F2;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        main {
            width: min(100% - 32px, 760px);
            margin: 28px auto;
        }

        section {
            margin-bottom: 20px;
            padding: 22px;
            border: 1px solid rgba(250, 247, 242, 0.12);
            border-radius: 12px;
            background: #264653;
        }

        h1,
        h2 {
            margin-top: 0;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid rgba(250, 247, 242, 0.25);
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.42);
            color: #FAF7F2;
            font: inherit;
        }

        button {
            margin-top: 14px;
            padding: 10px 16px;
            border: 0;
            border-radius: 8px;
            background: #2D6A4F;
            color: #FFFFFF;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .message {
            margin-bottom: 16px;
        }

        .error {
            color: #FECACA;
        }

        .success {
            color: #B7E4C7;
        }

        .ride {
            padding-top: 12px;
            border-top: 1px solid rgba(250, 247, 242, 0.15);
        }
    </style>
</head>
<body>
    <main>
        <h1>My Profile</h1>

        <?php if ($errorMessage !== ''): ?>
            <p class="message error" role="alert"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($successMessage !== ''): ?>
            <p class="message success" role="status"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <section>
            <h2>Account Details</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($account['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($account['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <label for="saved_password">Password</label>
            <input id="saved_password" type="password" value="********" readonly>
            <small>Your password is hidden. You can change it below.</small>
        </section>

        <section>
            <h2>Change Password</h2>
            <form method="post" action="Profile.php">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['profile_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="change_password">
                <label for="current_password">Current Password</label>
                <input id="current_password" name="current_password" type="password" required>
                <label for="new_password">New Password</label>
                <input id="new_password" name="new_password" type="password" required>
                <label for="confirm_password">Confirm New Password</label>
                <input id="confirm_password" name="confirm_password" type="password" required>
                <button type="submit">Change Password</button>
            </form>
        </section>

        <?php if ($activeRole === 'DRIVER'): ?>
            <section>
                <h2>Driver Rides</h2>
                <?php if ($activeRide): ?>
                    <div class="ride">
                        <p><strong>Student:</strong> <?php echo htmlspecialchars($activeRide['commuter_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Pick-up:</strong> <?php echo htmlspecialchars($activeRide['pickup_location'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Destination:</strong> <?php echo htmlspecialchars($activeRide['destination'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Passengers:</strong> <?php echo (int) $activeRide['passenger_count']; ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars($activeRide['ride_status'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <form method="post" action="Profile.php">
                            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['profile_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="ride_id" value="<?php echo (int) $activeRide['ride_id']; ?>">
                            <?php if ($activeRide['ride_status'] === 'AWAITING'): ?>
                                <input type="hidden" name="action" value="pickup">
                                <button type="submit">Student Picked Up — Start Ride</button>
                            <?php else: ?>
                                <input type="hidden" name="action" value="complete">
                                <button type="submit">Arrived — Complete Ride</button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php else: ?>
                    <h3>Ride Requests</h3>
                    <?php if (!$rideRequests): ?>
                        <p>No ride requests right now.</p>
                    <?php else: ?>
                        <?php foreach ($rideRequests as $request): ?>
                            <div class="ride">
                                <p><strong>Student:</strong> <?php echo htmlspecialchars($request['commuter_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p><strong>Pick-up:</strong> <?php echo htmlspecialchars($request['pickup_location'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p><strong>Destination:</strong> <?php echo htmlspecialchars($request['destination'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p><strong>Passengers:</strong> <?php echo (int) $request['passenger_count']; ?></p>
                                <form method="post" action="Profile.php">
                                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['profile_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="ride_id" value="<?php echo (int) $request['ride_id']; ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit">Accept Ride</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
