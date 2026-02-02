<?php
require_once "../config/db.php";

$search = trim($_GET['q'] ?? '');
if (!$search) {
    echo json_encode(['results' => [], 'count' => 0]);
    exit;
}

$like = "%{$search}%";
$stmt = $conn->prepare("
    SELECT b.booking_id, r.room_number, r.room_type,
           o.full_name, o.email, b.check_in, b.check_out, b.status
    FROM bookings b
    JOIN rooms r ON b.room_id = r.room_id
    JOIN occupants o ON b.occupant_id = o.occupant_id
    WHERE r.room_number LIKE ? OR o.full_name LIKE ?
       OR r.room_type LIKE ? OR o.email LIKE ?
    ORDER BY b.check_in DESC LIMIT 10
");
$stmt->bind_param("ssss", $like, $like, $like, $like);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'booking_id' => $row['booking_id'],
        'room_number' => $row['room_number'],
        'room_type' => $row['room_type'],
        'occupant_name' => $row['full_name'],
        'email' => $row['email'],
        'check_in' => date('M d, Y', strtotime($row['check_in'])),
        'check_out' => date('M d, Y', strtotime($row['check_out'])),
        'status' => $row['status']
    ];
}

header('Content-Type: application/json');
echo json_encode(['results' => $data, 'count' => count($data)]);
