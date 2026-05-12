<?php
/**
 * =====================================================
 * LOGOUT - Shared by Admin, Customer, Driver
 * =====================================================
 */

session_start();

// Clear all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Clear remember me cookie
setcookie('remember_token', '', time() - 3600, '/');

// Redirect to index  page
header("Location: index.php");
exit();
?>