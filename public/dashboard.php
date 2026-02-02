<?php

require_once "../includes/auth_check.php";
require_once "../config/db.php";
include "../includes/header.php";

// Get statistics
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$available_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status='available'")->fetch_assoc()['count'];
$total_occupants = $conn->query("SELECT COUNT(*) as count FROM occupants")->fetch_assoc()['count'];
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
$active_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status='confirmed' AND check_out >= CURDATE()")->fetch_assoc()['count'];

// Get recent bookings
$recent_bookings = $conn->query("
    SELECT 
        b.booking_id,
        b.check_in,
        b.check_out,
        b.status,
        r.room_number,
        r.room_type,
        o.full_name
    FROM bookings b
    JOIN rooms r ON b.room_id = r.room_id
    JOIN occupants o ON b.occupant_id = o.occupant_id
    ORDER BY b.created_at DESC
    LIMIT 5
");
?>

<h2>🏠 Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>



<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 30px 0;">
    <div class="stat-card" style="background: #3498db; color: white; padding: 20px; border-radius: 10px;">
        <div style="font-size: 36px; font-weight: bold;"><?= $total_rooms ?></div>
        <div>Total Rooms</div>
    </div>
    
    <div class="stat-card" style="background: #2ecc71; color: white; padding: 20px; border-radius: 10px;">
        <div style="font-size: 36px; font-weight: bold;"><?= $available_rooms ?></div>
        <div>Available Rooms</div>
    </div>
    
    <div class="stat-card" style="background: #9b59b6; color: white; padding: 20px; border-radius: 10px;">
        <div style="font-size: 36px; font-weight: bold;"><?= $total_occupants ?></div>
        <div>Total Occupants</div>
    </div>
    
    <div class="stat-card" style="background: #e74c3c; color: white; padding: 20px; border-radius: 10px;">
        <div style="font-size: 36px; font-weight: bold;"><?= $active_bookings ?></div>
        <div>Active Bookings</div>
    </div>
</div>

<h3>📅 Recent Bookings</h3>

<?php if ($recent_bookings->num_rows > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Room</th>
                    <th>Type</th>
                    <th>Occupant</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($booking['room_number']) ?></strong></td>
                        <td><?= htmlspecialchars($booking['room_type']) ?></td>
                        <td><?= htmlspecialchars($booking['full_name']) ?></td>
                        <td><?= date('M d, Y', strtotime($booking['check_in'])) ?></td>
                        <td><?= date('M d, Y', strtotime($booking['check_out'])) ?></td>
                        <td>
                            <?php
                            $status_colors = [
                                'confirmed' => 'green',
                                'pending' => 'orange',
                                'cancelled' => 'red',
                                'completed' => 'blue'
                            ];
                            $color = $status_colors[$booking['status']] ?? 'gray';
                            ?>
                            <span style="padding: 5px 10px; background: <?= $color ?>; color: white; border-radius: 5px; font-size: 12px;">
                                <?= ucfirst($booking['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="icon">📅</div>
        <p>No bookings yet</p>
        <a href="add_booking.php" class="btn btn-success">Create First Booking</a>
    </div>
<?php endif; ?>

<div style="margin-top: 30px;">
    <h3>Quick Actions</h3>
    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
        <a href="rooms.php" class="btn">🚪 View Rooms</a>
        <a href="bookings.php" class="btn">📅 View Bookings</a>
        <a href="search.php" class="btn">🔍 Search</a>
        <?php if (is_admin()): ?>
            <a href="add_room.php" class="btn btn-success">➕ Add Room</a>
            <a href="add_booking.php" class="btn btn-success">➕ Add Booking</a>
        <?php endif; ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
