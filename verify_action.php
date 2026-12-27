<?php
session_start();
include 'dbconn.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header('Location: verifier_dashboard.php');
    exit;
}

if(empty($_SESSION['account_id'])){
    header('Location: login.php');
    exit;
}

$verifier_id = (int) $_SESSION['account_id'];
$verification_id = (int) ($_POST['verification_id'] ?? 0);
$ride_id = (int) ($_POST['ride_id'] ?? 0);
$action = $_POST['action'] ?? '';
$notes = trim($_POST['verification_notes'] ?? '');
$posted_co2 = (float) ($_POST['co2_saved_kg'] ?? 0);

if ($verification_id <= 0 || $ride_id <= 0 || !in_array($action, ['approve', 'reject'], true) || $notes === '') {
    $_SESSION['flash_message'] = 'Invalid verification request or missing notes.';
    $_SESSION['flash_type'] = 'error';
    header('Location: verifier_dashboard.php');
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Lock the verification row and fetch ride participants/metrics
    $fetch_sql = "SELECT
                      rv.verification_status,
                      rv.co2_saved_kg,
                      rr.commuter_account_id,
                      rr.driver_account_id,
                      rr.distance_km,
                      rr.passenger_count
                  FROM ride_verifications rv
                  JOIN ride_requests rr ON rv.ride_id = rr.ride_id
                  WHERE rv.verification_id = ? AND rv.ride_id = ?
                  FOR UPDATE";
    $fetch_stmt = mysqli_prepare($conn, $fetch_sql);
    mysqli_stmt_bind_param($fetch_stmt, 'ii', $verification_id, $ride_id);
    mysqli_stmt_execute($fetch_stmt);
    $record = mysqli_fetch_assoc(mysqli_stmt_get_result($fetch_stmt));
    mysqli_stmt_close($fetch_stmt);

    if (!$record) {
        throw new RuntimeException('Verification record not found.');
    }

    if ($record['verification_status'] !== 'PENDING') {
        throw new RuntimeException('This ride has already been processed.');
    }

    $co2_kg = (float) $record['co2_saved_kg'];
    if ($co2_kg <= 0) {
        $co2_kg = $posted_co2;
    }
    if ($co2_kg <= 0) {
        $distance = (float) ($record['distance_km'] ?? 0);
        $pax = max(1, (int) ($record['passenger_count'] ?? 1));
        $co2_kg = round($distance * $pax * 0.12, 3);
    }

    $new_status = $action === 'approve' ? 'VERIFIED' : 'REJECTED';

    $upd_sql = "UPDATE ride_verifications
                SET verifier_account_id = ?,
                    co2_saved_kg = ?,
                    verification_status = ?,
                    verification_notes = ?,
                    verified_at = NOW()
                WHERE verification_id = ? AND verification_status = 'PENDING'";
    $upd_stmt = mysqli_prepare($conn, $upd_sql);
    mysqli_stmt_bind_param($upd_stmt, 'idssi', $verifier_id, $co2_kg, $new_status, $notes, $verification_id);
    mysqli_stmt_execute($upd_stmt);
    $affected = mysqli_stmt_affected_rows($upd_stmt);
    mysqli_stmt_close($upd_stmt);

    if ($affected !== 1) {
        throw new RuntimeException('Failed to update verification status.');
    }

    $commuter_id = (int) $record['commuter_account_id'];
    $driver_id = !empty($record['driver_account_id']) ? (int) $record['driver_account_id'] : null;

    if ($action === 'approve') {
        $total_points = max(10, (int) round($co2_kg * 10));

        if ($driver_id !== null) {
            $driver_pts = (int) round($total_points * 0.6);
            $commuter_pts = max(0, $total_points - $driver_pts);
        } else {
            $driver_pts = 0;
            $commuter_pts = $total_points;
        }

        $ins_sql = "INSERT INTO points_transactions
                        (account_id, transaction_type, points_change, description, source_type, source_id, awarded_by)
                    VALUES (?, 'VERIFIER_REWARD', ?, ?, 'RIDE', ?, ?)";
        $ins_stmt = mysqli_prepare($conn, $ins_sql);

        if ($commuter_pts > 0) {
            $desc = "Verified ride #{$ride_id} CO2 savings (commuter)";
            mysqli_stmt_bind_param($ins_stmt, 'iisii', $commuter_id, $commuter_pts, $desc, $ride_id, $verifier_id);
            mysqli_stmt_execute($ins_stmt);
        }

        if ($driver_id !== null && $driver_pts > 0) {
            $desc = "Verified ride #{$ride_id} CO2 savings (driver)";
            mysqli_stmt_bind_param($ins_stmt, 'iisii', $driver_id, $driver_pts, $desc, $ride_id, $verifier_id);
            mysqli_stmt_execute($ins_stmt);
        }

        mysqli_stmt_close($ins_stmt);
    }

    mysqli_commit($conn);
    $_SESSION['flash_message'] = "Ride #{$ride_id} marked as {$new_status}.";
    $_SESSION['flash_type'] = 'success';

    // <--- PUT IT RIGHT HERE (only on approve, after commit) --->
    if ($action === 'approve') {
        $achievementFnFile = __DIR__ . '/achievementFunctions.php';
        if (is_file($achievementFnFile)) {
            require_once $achievementFnFile;

            if (function_exists('awardAchievements')) {
                $awardedNames = [];

                try {
                    $awardedNames = array_merge(
                        $awardedNames,
                        awardAchievements($conn, $commuter_id)
                    );

                    if ($driver_id !== null && $driver_id !== $commuter_id) {
                        $awardedNames = array_merge(
                            $awardedNames,
                            awardAchievements($conn, $driver_id)
                        );
                    }

                    if (!empty($awardedNames)) {
                        $_SESSION['flash_message'] .= ' Achievements awarded: ' . implode(', ', array_unique($awardedNames)) . '.';
                    }
                } catch (Throwable $achErr) {
                    $_SESSION['flash_message'] .= ' (Achievement check skipped: ' . $achErr->getMessage() . ')';
                }
            }
        }
    }
} catch (Throwable $e) {
    mysqli_rollback($conn);
    $_SESSION['flash_message'] = $e->getMessage();
    $_SESSION['flash_type'] = 'error';
}

mysqli_close($conn);
header('Location: verifier_dashboard.php');
exit;