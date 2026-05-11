<?php
/**
 * API: Cancel a pending booking
 * POST /api/cancel_booking.php
 * Body: { booking_id }
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']))
    jsonResponse(false, 'Unauthorized');
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    jsonResponse(false, 'Method not allowed');

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = (int) ($data['booking_id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

if (!$bookingId)
    jsonResponse(false, 'Booking ID required.');

$db = getDB();

// Get booking — admin can cancel any, user only their own
$stmt = $db->prepare("SELECT b.*, ps.id AS slot_id FROM bookings b JOIN parking_slots ps ON b.slot_id = ps.id WHERE b.id = ? LIMIT 1");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking)
    jsonResponse(false, 'Booking not found.');
if ($_SESSION['role'] !== 'admin' && $booking['user_id'] != $userId)
    jsonResponse(false, 'Access denied.');
if (!in_array($booking['status'], ['pending', 'confirmed']))
    jsonResponse(false, 'Only pending/confirmed bookings can be cancelled.');

$db->beginTransaction();
try {
    $db->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$bookingId]);
    $db->prepare("UPDATE parking_slots SET status='available' WHERE id=?")->execute([$booking['slot_id']]);
    $db->commit();
    jsonResponse(true, 'Booking cancelled successfully.');
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, 'Cancellation failed.');
}
