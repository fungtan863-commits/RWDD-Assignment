<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <?php include 'header.php'; ?>
    <?php
    if (isset($_SESSION['role'])) {
        if ($_SESSION['role'] == 'admin') {
            include 'navAdmin.php';
            echo "<h2>Welcome Admin, " . $_SESSION['name'] . "</h2>";
        } elseif ($_SESSION['role'] == 'driver') {
            include 'navDriver.php';
            echo "<h2>Welcome Driver, " . $_SESSION['name'] . "</h2>";
        } elseif ($_SESSION['role'] == 'verifier') {
            include 'navVerifier.php';
            echo "<h2>Welcome Verifier, " . $_SESSION['name'] . "</h2>";
        } elseif ($_SESSION['role'] == 'commuter') {
            include 'navCommuter.php';
            echo "<h2>Welcome Commuter, " . $_SESSION['name'] . "</h2>";
        }
    } else {
        include 'navGuest.php';
        echo "<h2>Welcome Guest</h2>";
    }
    ?>
</body>
</html>