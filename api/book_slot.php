<?php
/**
 * API: Book a parking slot
 * POST /api/book_slot.php
 * Body: { slot_id, vehicle_number, vehicle_type_id }
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']))
    jsonResponse(false, 'Unauthorized');
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    jsonResponse(false, 'Method not allowed');

$data = json_decode(file_get_contents('php://input'), true);
$slotId = (int) ($data['slot_id'] ?? 0);
$vehicleNumber = strtoupper(trim($data['vehicle_number'] ?? ''));
$vehicleTypeId = (int) ($data['vehicle_type_id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

if (!$slotId || !$vehicleNumber || !$vehicleTypeId) {
    jsonResponse(false, 'All fields are required.');
}

if (!preg_match('/^[A-Z0-9\-]{3,15}$/', $vehicleNumber)) {
    jsonResponse(false, 'Invalid vehicle number format.');
}

$db = getDB();

// Check slot availability
$stmt = $db->prepare('SELECT id, status, vehicle_type_id FROM parking_slots WHERE id = ? FOR UPDATE');
$stmt->execute([$slotId]);
$slot = $stmt->fetch();

if (!$slot)
    jsonResponse(false, 'Slot not found.');
if ($slot['status'] !== 'available')
    jsonResponse(false, 'Slot is no longer available.');
if ($slot['vehicle_type_id'] != $vehicleTypeId)
    jsonResponse(false, 'Vehicle type does not match slot type.');

// Check for duplicate active booking by user
$active = $db->prepare("SELECT id FROM bookings WHERE user_id = ? AND status IN ('pending','confirmed') LIMIT 1");
$active->execute([$userId]);
if ($active->fetch())
    jsonResponse(false, 'You already have an active booking.');

$db->beginTransaction();
try {
    // Create booking
    $ins = $db->prepare("INSERT INTO bookings (user_id, slot_id, vehicle_number, vehicle_type_id, status) VALUES (?,?,?,?,'pending')");
    $ins->execute([$userId, $slotId, $vehicleNumber, $vehicleTypeId]);
    $bookingId = $db->lastInsertId();

    // Update slot status
    $db->prepare("UPDATE parking_slots SET status='booked' WHERE id=?")->execute([$slotId]);

    $db->commit();
    jsonResponse(true, 'Slot booked successfully!', ['booking_id' => $bookingId]);
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, 'Booking failed. Please try again.');
}
