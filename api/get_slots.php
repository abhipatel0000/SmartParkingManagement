<?php
/**
 * API: Get all parking slots with real-time status
 * GET /api/get_slots.php?type_id=1&floor=G
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(false, 'Unauthorized', ['redirect' => '/Smart Parking Management System/login.php']);
}

$db = getDB();
$where = ['1=1'];
$params = [];

if (!empty($_GET['type_id'])) {
    $where[] = 'ps.vehicle_type_id = ?';
    $params[] = (int) $_GET['type_id'];
}
if (!empty($_GET['floor'])) {
    $where[] = 'ps.floor = ?';
    $params[] = $_GET['floor'];
}

$sql = "
    SELECT ps.id, ps.slot_number, ps.floor, ps.status, ps.vehicle_type_id,
           vt.name AS vehicle_type, pr.rate_per_hour
    FROM parking_slots ps
    JOIN vehicle_types vt ON ps.vehicle_type_id = vt.id
    JOIN parking_rates pr ON pr.vehicle_type_id = ps.vehicle_type_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY ps.floor, ps.slot_number
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$slots = $stmt->fetchAll();

// Summary counts
$summary = ['total' => count($slots), 'available' => 0, 'booked' => 0, 'occupied' => 0];
foreach ($slots as $s)
    $summary[$s['status']]++;

jsonResponse(true, 'OK', ['slots' => $slots, 'summary' => $summary]);
