<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Booking System</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header>
    <h1>🏨 Hostel / Room Booking System</h1>
    <nav>
        <a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>🏠 Dashboard</a>
        <a href="rooms.php" <?php echo basename($_SERVER['PHP_SELF']) == 'rooms.php' ? 'class="active"' : ''; ?>>🚪 Rooms</a>
        <a href="occupants.php" <?php echo basename($_SERVER['PHP_SELF']) == 'occupants.php' ? 'class="active"' : ''; ?>>👥 Occupants</a>
        <a href="bookings.php" <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'class="active"' : ''; ?>>📅 Bookings</a>
        <a href="search.php" <?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'class="active"' : ''; ?>>🔍 Search</a>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="margin-left: auto; color: white;">
                👤 <?= htmlspecialchars($_SESSION['full_name']) ?> 
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <span style="background: gold; color: black; padding: 2px 8px; border-radius: 3px; font-size: 11px;">ADMIN</span>
                <?php endif; ?>
            </span>
            <a href="logout.php" style="color: #ff6b6b;">🚪 Logout</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">
