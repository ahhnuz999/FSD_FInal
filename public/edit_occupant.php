<?php
require_once "../includes/auth_check.php";
require_once "../config/db.php";

// 🔥 Enable errors (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_GET['id'])) {
    die("ID missing");
}

$id = (int)$_GET['id'];

// Fetch occupant
$stmt = $conn->prepare("SELECT * FROM occupants WHERE occupant_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$occupant = $stmt->get_result()->fetch_assoc();

if (!$occupant) {
    die("Occupant not found");
}

$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name          = trim($_POST["full_name"]);
    $email         = trim($_POST["email"]);
    $phone         = trim($_POST["phone"]);
    $address       = trim($_POST["address"]);
    $room_id       = (int)$_POST["current_room_id"];
    $check_in_date = trim($_POST["check_in_date"]);

    // 🔎 Check duplicate name (exclude current occupant)
    $check = $conn->prepare(
        "SELECT occupant_id FROM occupants 
         WHERE full_name = ? AND occupant_id != ?"
    );
    $check->bind_param("si", $name, $id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "⚠️ This occupant name already exists.";
    } else {
        $update = $conn->prepare(
            "UPDATE occupants 
             SET full_name=?, email=?, phone=?, address=?, current_room_id=?, check_in_date=? 
             WHERE occupant_id=?"
        );
        $update->bind_param(
            "ssssssi",
            $name,
            $email,
            $phone,
            $address,
            $room_id,
            $check_in_date,
            $id
        );

        if ($update->execute()) {
            // Decide room status based on check-in date
            $today = date('Y-m-d');
            if ($check_in_date > $today) {
                $newStatus = 'booked';
            } else {
                $newStatus = 'occupied';
            }

            // Update room status safely
            $updateRoom = $conn->prepare(
                "UPDATE rooms SET status = ? WHERE room_id = ?"
            );
            $updateRoom->bind_param("si", $newStatus, $room_id);
            $updateRoom->execute();

            $success = "✅ Occupant updated successfully!";

            // Refresh occupant data
            $stmt = $conn->prepare("SELECT * FROM occupants WHERE occupant_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $occupant = $stmt->get_result()->fetch_assoc();

        } else {
            $error = "⚠️ Failed to update occupant: " . $update->error;
        }
    }
}

include "../includes/header.php";
?>

<h2>✏️ Edit Occupant</h2>

<?php if ($error): ?>
    <div class="message error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="message success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="POST">

    <label>Full Name:</label><br>
    <input type="text" name="full_name"
           value="<?= htmlspecialchars($occupant['full_name']) ?>" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email"
           value="<?= htmlspecialchars($occupant['email']) ?>"><br><br>

    <label>Phone:</label><br>
    <input type="text" name="phone"
           value="<?= htmlspecialchars($occupant['phone']) ?>"><br><br>

    <label>Address:</label><br>
    <input type="text" name="address"
           value="<?= htmlspecialchars($occupant['address']) ?>"><br><br>

    <label>Room:</label><br>
    <select name="current_room_id" required>
        <?php
        $rooms = $conn->query("SELECT room_id, room_number, status FROM rooms");
        while ($row = $rooms->fetch_assoc()) {
            $selected = ($row['room_id'] == $occupant['current_room_id']) ? "selected" : "";
            echo "<option value='{$row['room_id']}' $selected>
                    Room {$row['room_number']} ({$row['status']})
                  </option>";
        }
        ?>
    </select><br><br>

    <label>Check-in Date:</label><br>
    <input type="date" name="check_in_date"
           value="<?= htmlspecialchars($occupant['check_in_date']) ?>"><br><br>

    <button type="submit">💾 Update</button>
    <a href="occupants.php" class="btn btn-secondary">❌ Cancel</a>
</form>

<?php include "../includes/footer.php"; ?>