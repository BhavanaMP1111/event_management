<?php
// Start session if needed
session_start();

// Optional: You can add a check here for login/authentication
// Example:
// if(!isset($_SESSION['admin_logged_in'])) {
//     header("Location: login.php");
//     exit;
// }

// Redirect to admin_dashboard.php
header("Location: student_dashboard.php");
exit();
?>