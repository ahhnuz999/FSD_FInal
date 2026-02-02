<?php
require_once "../includes/auth_check.php";
require_once "../config/db.php";

if (!isset($_GET['id'])) {
    header("Location: bookings.php");
    exit;
}

$booking_id = (int) $_GET['id'];

// Get booking details before deleting
$get_booking = $conn->prepare("SELECT room_id, occupant_id FROM bookings WHERE booking_id = ?");
$get_booking->bind_param("i", $booking_id);
$get_booking->execute();
$booking_data = $get_booking->get_result()->fetch_assoc();

if ($booking_data) {
    $room_id = $booking_data['room_id'];
    $occupant_id = $booking_data['occupant_id'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete the booking
        $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        
        // Clear occupant's room assignment
        $clear_occupant = $conn->prepare(
            "UPDATE occupants 
             SET current_room_id = NULL, check_in_date = NULL
             WHERE occupant_id = ?"
        );
        $clear_occupant->bind_param("i", $occupant_id);
        $clear_occupant->execute();
        
        // Update room status to available
        $update_room = $conn->prepare(
            "UPDATE rooms 
             SET status = 'available'
             WHERE room_id = ?"
        );
        $update_room->bind_param("i", $room_id);
        $update_room->execute();
        
        // Commit all changes
        $conn->commit();
    } catch (Exception $e) {
        // Rollback if error
        $conn->rollback();
    }
}

header("Location: bookings.php");
exit;
