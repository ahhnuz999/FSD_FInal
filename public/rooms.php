<?php
require_once "../includes/auth_check.php";
require_once "../config/db.php";
include "../includes/header.php";

// Get all rooms with occupant info if occupied/booked
$query = "
    SELECT 
        r.*,
        o.full_name as occupant_name,
        o.check_in_date
    FROM rooms r
    LEFT JOIN occupants o ON r.room_id = o.current_room_id
    ORDER BY r.room_number
";
$result = $conn->query($query);

$today = date('Y-m-d'); // current date
?>

<div class="page-actions">
    <h2>🚪 Rooms Management</h2>
    <a href="add_room.php" class="btn btn-success">➕ Add New Room</a>
</div>

<?php if ($result && $result->num_rows > 0): ?>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Room Number</th>
                    <th>Type</th>
                    <th>Capacity</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Current Occupant</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()):  
                $status = $row['status'];

                // Dynamic status calculation
                if ($status !== 'maintenance') {
                    if (!empty($row['check_in_date'])) {
                        if ($row['check_in_date'] > $today) {
                            $status = 'booked';   // future check-in
                        } elseif ($row['check_in_date'] <= $today) {
                            $status = 'occupied'; // today or past check-in
                        }
                    } else {
                        $status = 'available'; // no occupant
                    }
                }

                // Status icons and classes
                if ($status == 'available') {
                    $status_class = 'status-available';
                    $status_icon  = '✅';
                } elseif ($status == 'booked') {
                    $status_class = 'status-booked';
                    $status_icon  = '📅';
                } elseif ($status == 'occupied') {
                    $status_class = 'status-occupied';
                    $status_icon  = '🔒';
                } else { // maintenance
                    $status_class = 'status-maintenance';
                    $status_icon  = '🔧';
                }
            ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['room_number']) ?></strong></td>
                    <td><?= htmlspecialchars($row['room_type']) ?></td>
                    <td><?= htmlspecialchars($row['capacity']) ?> persons</td>
                    <td>₹<?= number_format($row['price'], 2) ?></td>
                    <td>
                        <span class="status-badge <?= $status_class ?>">
                            <?= $status_icon ?> <?= ucfirst($status) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($row['occupant_name']): ?>
                            <strong><?= htmlspecialchars($row['occupant_name']) ?></strong><br>
                            <small style="color: #666;">
                                <?= ($status === 'booked' ? 'From' : 'Since') ?>
                                <?= date('M d, Y', strtotime($row['check_in_date'])) ?>
                            </small>
                        <?php else: ?>
                            <span style="color: #999;">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="edit_room.php?id=<?= $row['room_id'] ?>">✏️ Edit</a> |
                        <a href="delete_room.php?id=<?= $row['room_id'] ?>"
                           class="delete"
                           onclick="return confirm('Are you sure you want to delete this room?')">🗑️ Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="icon">🚪</div>
        <p>No rooms found</p>
        <a href="add_room.php" class="btn btn-success">Add Your First Room</a>
    </div>
<?php endif; ?>

<?php include "../includes/footer.php"; ?>