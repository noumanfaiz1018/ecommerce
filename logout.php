<?php
require_once 'includes/functions.php';

// Destroy all session data (logs the user out)
$_SESSION = [];
session_destroy();

session_start();
setFlash('success', 'You have been logged out successfully.');
header('Location: index.php');
exit;
