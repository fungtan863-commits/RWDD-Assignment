<?php
session_start();

// Clear all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect to Guestdashboard.php
header("Location: Guestdashboard.php");
exit();
?>