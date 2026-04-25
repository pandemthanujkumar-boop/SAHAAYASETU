<?php
// ========== pages/logout.php ==========
require_once '../db.php';
// Logout user
logoutUser();

// Redirect to home page
header('Location: ../index.php');
exit();
?>
<?php
session_start();
session_destroy();
header("Location: ../index.php");
exit();
?>