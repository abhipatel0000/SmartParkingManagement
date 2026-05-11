<?php
/**
 * API: Record vehicle exit & calculate bill
 * POST /api/vehicle_exit.php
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

// Get booking with rate
$stmt = $db->prepare("
    SELECT b.*, ps.id AS slot_id, pr.rate_per_hour,
           vl.id AS log_id, vl.entry_time
    FROM bookings b
    JOIN parking_slots ps ON b.slot_id = ps.id
    JOIN parking_rates pr ON pr.vehicle_type_id = b.vehicle_type_id
    LEFT JOIN vehicle_logs vl ON vl.booking_id = b.id AND vl.exit_time IS NULL
    WHERE b.id = ? LIMIT 1
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking)
    jsonResponse(false, 'Booking not found.');
if (!$booking['log_id'])
    jsonResponse(false, 'No active vehicle log found for this booking.');
if ($booking['status'] !== 'confirmed')
    jsonResponse(false, 'Booking is not in confirmed state.');

// Calculate duration & charge
$entryTime = new DateTime($booking['entry_time']);
$exitTime = new DateTime();
$diffSeconds = $exitTime->getTimestamp() - $entryTime->getTimestamp();
$durationMin = max(1, (int) ceil($diffSeconds / 60)); // at least 1 minute
$durationHrs = $diffSeconds / 3600;
$amount = max(round($booking['rate_per_hour'] * max(0.5, $durationHrs), 2), (float) $booking['rate_per_hour'] * 0.5);
// Minimum half-hour charge
$amount = round($amount, 2);

$db->beginTransaction();
try {
    // Update vehicle log
    $db->prepare("UPDATE vehicle_logs SET exit_time=NOW(), duration_minutes=? WHERE id=?")
        ->execute([$durationMin, $booking['log_id']]);

    // Update booking
    $db->prepare("UPDATE bookings SET status='completed' WHERE id=?")->execute([$bookingId]);

    // Release slot
    $db->prepare("UPDATE parking_slots SET status='available' WHERE id=?")->execute([$booking['slot_id']]);

    // Create payment record
    $db->prepare("INSERT INTO payments (booking_id, amount, status) VALUES (?,?,'pending')")
        ->execute([$bookingId, $amount]);

    $db->commit();

    jsonResponse(true, 'Exit recorded. Bill generated.', [
        'booking_id' => $bookingId,
        'entry_time' => $booking['entry_time'],
        'exit_time' => $exitTime->format('Y-m-d H:i:s'),
        'duration_min' => $durationMin,
        'rate_per_hour' => $booking['rate_per_hour'],
        'amount' => $amount,
    ]);
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, 'Exit recording failed: ' . $e->getMessage());
}
