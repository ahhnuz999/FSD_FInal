<?php

require_once "../config/db.php";

// Return JSON response
header('Content-Type: application/json');

if (!isset($_GET['room_id'], $_GET['check_in'], $_GET['check_out'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

$room_id   = (int) $_GET['room_id'];
$check_in  = $_GET['check_in'];
$check_out = $_GET['check_out'];

// Validate dates
if (strtotime($check_out) <= strtotime($check_in)) {
    echo json_encode(['status' => 'error', 'message' => 'Check-out must be after check-in']);
    exit;
}

// Check for conflicting bookings
$stmt = $conn->prepare("
    SELECT booking_id, check_in, check_out
    FROM bookings
    WHERE room_id = ?
      AND status IN ('confirmed', 'pending')
      AND check_in < ?
      AND check_out > ?
");

$stmt->bind_param("iss", $room_id, $check_out, $check_in);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $conflict = $result->fetch_assoc();
    echo json_encode([
        'status' => 'not_available',
        'message' => 'Room is already booked from ' . date('M d, Y', strtotime($conflict['check_in'])) . ' to ' . date('M d, Y', strtotime($conflict['check_out']))
    ]);
} else {
    // Calculate number of nights and estimated price
    $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
    
    // Get room price
    $price_query = $conn->prepare("SELECT price FROM rooms WHERE room_id = ?");
    $price_query->bind_param("i", $room_id);
    $price_query->execute();
    $price_result = $price_query->get_result();
    $room = $price_result->fetch_assoc();
    $total_price = $room['price'] * $nights;
    
    echo json_encode([
        'status' => 'available',
        'message' => 'Room is available!',
        'nights' => $nights,
        'price_per_night' => $room['price'],
        'total_price' => number_format($total_price, 2)
    ]);
}

$stmt->close();
