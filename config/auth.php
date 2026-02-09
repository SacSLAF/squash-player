<?php
require_once "functions.php";

safeSessionStart();
checkSessionTimeout(1800);

/**
 * Basic access check: ensures user is logged in.
 */
function checkAccess() {
    if (!isset($_SESSION['user_id'])) {
        // Detect if we are in a subfolder (like /players/ or /scores/) 
        // to go back to the root index.php correctly.
        $script = $_SERVER['SCRIPT_NAME'];
        $path = (strpos($script, 'players/') !== false || strpos($script, 'tournaments/') !== false || strpos($script, 'scores/') !== false) ? "../index.php" : "index.php";
        
        header("Location: " . $path);
        exit();
    }
}

/**
 * Strict access check: ensures user is an admin.
 */
function adminOnly() {
    // First, check if user is even logged in
    checkAccess();
    
    // Then, check if user has the admin role
    if ($_SESSION['role'] !== 'admin') {
        die("<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>
                <h2>Access Denied</h2>
                <p>You do not have administrative privileges to view this page.</p>
                <a href='../home.php'>Return to Dashboard</a>
              </div>");
    }
}
?>