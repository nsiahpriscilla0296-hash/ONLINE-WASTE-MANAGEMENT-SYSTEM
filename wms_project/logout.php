<?php
session_start();

// Store user's name for the message
$username = isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'User';

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Start new session just for the message
session_start();
$_SESSION['logout_message'] = "Goodbye, user! You've been successfully logged out.";
session_write_close();

// Redirect to index.php
header("Location: index.php");
exit();
?>