<?php
/**
 * Logout Page
 */

require_once __DIR__ . '/../../config.php';

// Logout the user
logoutUser();

// Redirect to login page - Use absolute path to avoid double path issue
redirect('/intervention/pages/auth/login.php');
?>
