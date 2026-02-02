<?php
/**
 * Index Page - Landing page
 * Redirects to dashboard if logged in, otherwise to login
 */

session_start();

if (isset($_SESSION['user_id'])) {
    // User is logged in, go to dashboard
    header("Location: dashboard.php");
} else {
    // User is not logged in, go to login
    header("Location: login.php");
}
exit();

