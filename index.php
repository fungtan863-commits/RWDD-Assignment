<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Achievement System</title>
</head>

<body>

    <?php include 'header.php'; ?>

    <?php
    echo "<h2>Testing index.php</h2>";

    if (isset($_SESSION['role'])) {

        echo "Your role is: " . $_SESSION['role'];

        if ($_SESSION['role'] == 'admin') {
            include 'navAdmin.php';
            echo "<h2>Welcome Admin, " . $_SESSION['name'] . "</h2>";

        } elseif ($_SESSION['role'] == 'driver') {
            include 'navDriver.php';
            echo "<h2>Welcome Driver, " . $_SESSION['name'] . "</h2>";

        } elseif ($_SESSION['role'] == 'verifier') {
            echo "<h2>Welcome Verifier, " . $_SESSION['name'] . "</h2>";

        } elseif ($_SESSION['role'] == 'commuter') {
            echo "<h2>Welcome Commuter, " . $_SESSION['name'] . "</h2>";

        } else {
            echo "<h2>Unknown role</h2>";
        }

    } else {
        echo "<h2>No session detected</h2>";

        include 'navGuest.php';

        echo "<h2>Welcome Guest</h2>";
    }
    ?>

</body>
</html>