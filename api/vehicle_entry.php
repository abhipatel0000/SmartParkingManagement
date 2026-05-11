<?php
/**
 * API: Record vehicle entry
 * POST /api/vehicle_entry.php
 * Body: { booking_id }
 * Admin only
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']))
    jsonResponse(false, 'Unauthorized');
if ($_SESSION['role'] !== 'admin')
    jsonResponse(false, 'Admin access required');
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    jsonResponse(false, 'Method not allowed');

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = (int) ($data['booking_id'] ?? 0);

if (!$bookingId)
    jsonResponse(false, 'Booking ID required.');

$db = getDB();

$stmt = $db->prepare("SELECT b.*, ps.id AS slot_id FROM bookings b JOIN parking_slots ps ON b.slot_id = ps.id WHERE b.id = ? LIMIT 1");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking)
    jsonResponse(false, 'Booking not found.');
if ($booking['status'] !== 'pending' && $booking['status'] !== 'confirmed') {
    jsonResponse(false, 'Booking is not in a valid state for entry.');
}

// Check no existing log
$logCheck = $db->prepare("SELECT id FROM vehicle_logs WHERE booking_id = ? AND exit_time IS NULL LIMIT 1");
$logCheck->execute([$bookingId]);
if ($logCheck->fetch())
    jsonResponse(false, 'Vehicle already inside.');

$db->beginTransaction();
try {
    // Create vehicle log
    $db->prepare("INSERT INTO vehicle_logs (booking_id) VALUES (?)")->execute([$bookingId]);

    // Update booking and slot
    $db->prepare("UPDATE bookings SET status='confirmed', confirmed_at=NOW() WHERE id=?")->execute([$bookingId]);
    $db->prepare("UPDATE parking_slots SET status='occupied' WHERE id=?")->execute([$booking['slot_id']]);

    $db->commit();
    jsonResponse(true, 'Vehicle entry recorded successfully.');
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, 'Entry recording failed.');
}
