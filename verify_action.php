<?php
session_start();
include 'dbcon.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_id'], $_POST['action'])){
    $log_id = (int) $_POST['log_id'];
    $user_id = (int) $_POST['user_id'];
    $co2_saved = (float) $_POST['co2_saved'];
    $notes = mysqli_real_escape_string($conn, trim($_POST['verifier_notes'] ?? ''));
    $action = $_POST['action'];

    $verifier_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id']: 0;

    if ($action === 'approve'){
        $points_earned = max(10, (int) round($co2_saved * 10));

        $update_log = "UPDATE Commute_Logs
                       SET status = 'Approved'
                       verifier_id = $verifier_id,
                       verifier_notes = '$notes'
                       WHERE log_id = $log_id";

        if (mysqli_query($conn, $update_log)){
            $update_points = "UPDATE Users 
                              SET grren_points = green_points + $points_earned
                              WHERE user_id = $user_id";
            mysqli_query($conn, $update_points);
        }
    }elseif ($action === 'reject'){
        $update_log = "UPDATE Commute_Logs
                       SET status = 'Rejected',
                         verifier_id = $verifier_id,
                         verifier_notes = '$notes'
                        WHERE log_id = $log_id";
        mysqli_query(($conn, $update_log);)
    }

    mysqli_close($conn);
    header("Location: verifier_dashboard.php");
    exit();
}else{
    header("Location: verifier_dashboard.php");
    exit();
}
?>