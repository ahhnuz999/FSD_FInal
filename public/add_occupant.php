<?php
require_once "../includes/auth_check.php";
require_once "../config/db.php";

// Enable error reporting (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name          = trim($_POST["full_name"]);
    $email         = trim($_POST["email"]);
    $phone         = trim($_POST["phone"]);
    $address       = trim($_POST["address"]);
    $room_id       = intval($_POST["room_id"]);
    $check_in_date = trim($_POST["check_in_date"]);

    if ($name && $room_id && $check_in_date) {

        // 🔎 Check if occupant name already exists
        $checkStmt = $conn->prepare(
            "SELECT occupant_id FROM occupants WHERE full_name = ?"
        );
        $checkStmt->bind_param("s", $name);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {

            $error = "⚠️ This occupant name is already registered.";

        } else {

            // ➕ Insert new occupant
            $stmt = $conn->prepare(
                "INSERT INTO occupants 
                (full_name, email, phone, address, current_room_id, check_in_date)
                VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssis", $name, $email, $phone, $address, $room_id, $check_in_date);

            if ($stmt->execute()) {

                // 🔒 Update room status
                $updateRoom = $conn->prepare(
                    "UPDATE rooms SET status = 'unavailable' WHERE room_id = ?"
                );
                $updateRoom->bind_param("i", $room_id);
                $updateRoom->execute();

                $success = "✅ Occupant added successfully!";

            } else {

                // Handles UNIQUE constraint fallback
                if ($conn->errno == 1062) {
                    $error = "⚠️ This occupant name already exists.";
                } else {
                    $error = "⚠️ Failed to add occupant: " . $stmt->error;
                }
            }
        }

    } else {
        $error = "⚠️ Full name, room, and check-in date are required.";
    }
}

include "../includes/header.php";
?>

<h2>➕ Add New Occupant</h2>

<?php if ($error): ?>
    <div class="message error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="message success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="form-container">
    <form method="POST">

        <div class="form-group">
            <label>Full Name: *</label>
            <input type="text" name="full_name" required placeholder="Enter full name">
        </div>

        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" placeholder="email@example.com">
        </div>

        <div class="form-group">
            <label>Phone:</label>
            <input type="tel" name="phone" placeholder="+977 98XXXXXXX">
        </div>

        <div class="form-group">
            <label>Address:</label>
            <input type="text" name="address" placeholder="Street, City">
        </div>

        <div class="form-group">
            <label>Room: *</label>
            <select name="room_id" required>
                <option value="">-- Select Available Room --</option>
                <?php
                $result = $conn->query(
                    "SELECT MIN(room_id) AS room_id, room_number 
                     FROM rooms 
                     WHERE status = 'available' 
                     GROUP BY room_number 
                     ORDER BY room_number"
                );

                while ($row = $result->fetch_assoc()) {
                    echo "<option value='{$row['room_id']}'>
                            Room {$row['room_number']}
                          </option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label>Check-in Date: *</label>
            <input type="date" name="check_in_date" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success">💾 Add Occupant</button>
            <a href="occupants.php" class="btn btn-secondary">❌ Cancel</a>
        </div>

    </form>
</div>

<?php include "../includes/footer.php"; ?>
