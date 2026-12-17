<?php
session_start();

// Check if the user has already confirmed via the JavaScript popup
if (isset($_GET['confirm']) && $_GET['confirm'] === 'true') {
    // Clear all session variables
    session_unset();

    // Destroy the session
    session_destroy();

    // Redirect to Guestdashboard.php
    header("Location: Guestdashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Signing Out</title>
</head>
<body>
    <script>
        if (confirm("Are you sure you want to sign out?")) {
            // User clicked OK: reload this script with ?confirm=true to run the PHP logout
            window.location.href = "signout.php?confirm=true";
        } else {
            window.history.back();
        }
    </script>
</body>
</html>