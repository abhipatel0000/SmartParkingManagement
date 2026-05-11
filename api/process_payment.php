<?php
/**
 * API: Process payment
 * POST /api/process_payment.php
 * Body: { booking_id, method }
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']))
    jsonResponse(false, 'Unauthorized');
if ($_SERVER['REQUEST_METHOD'] !== 'POST')
    jsonResponse(false, 'Method not allowed');

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = (int) ($data['booking_id'] ?? 0);
$method = in_array($data['method'] ?? '', ['cash', 'online']) ? $data['method'] : 'cash';
$userId = (int) $_SESSION['user_id'];

if (!$bookingId)
    jsonResponse(false, 'Booking ID required.');

$db = getDB();

// Verify ownership (admin can pay for anyone)
$stmt = $db->prepare("SELECT b.user_id, p.id AS pay_id, p.status FROM bookings b JOIN payments p ON p.booking_id = b.id WHERE b.id = ? ORDER BY p.id DESC LIMIT 1");
$stmt->execute([$bookingId]);
$record = $stmt->fetch();

if (!$record)
    jsonResponse(false, 'Payment record not found for this booking.');
if ($_SESSION['role'] !== 'admin' && $record['user_id'] != $userId)
    jsonResponse(false, 'Access denied.');
if ($record['status'] === 'paid')
    jsonResponse(false, 'Payment already completed.');

$db->prepare("UPDATE payments SET status='paid', method=?, paid_at=NOW() WHERE id=?")
    ->execute([$method, $record['pay_id']]);

jsonResponse(true, 'Payment successful!', ['method' => $method]);
