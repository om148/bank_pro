<?php
session_start();

/* Unset all session variables */
$_SESSION = array();

/* Destroy session */
session_destroy();

/* Prevent back button access */
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

/* Redirect to home page */
header("Location: index.php");
exit();
?>
