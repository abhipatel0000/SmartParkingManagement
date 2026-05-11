<?php
/**
 * API: Admin - CRUD for parking slots
 * GET    → list all slots
 * POST   → add slot
 * PUT    → update slot
 * DELETE → delete slot
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin')
    jsonResponse(false, 'Admin access required');

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $db->query("
        SELECT ps.*, vt.name AS vehicle_type
        FROM parking_slots ps
        JOIN vehicle_types vt ON ps.vehicle_type_id = vt.id
        ORDER BY ps.floor, ps.slot_number
    ")->fetchAll();
    jsonResponse(true, 'OK', ['slots' => $rows]);

} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $slotNumber = strtoupper(trim($data['slot_number'] ?? ''));
    $floor = trim($data['floor'] ?? 'G');
    $typeId = (int) ($data['vehicle_type_id'] ?? 0);

    if (!$slotNumber || !$floor || !$typeId)
        jsonResponse(false, 'All fields required.');

    try {
        $db->prepare("INSERT INTO parking_slots (slot_number, floor, vehicle_type_id) VALUES (?,?,?)")
            ->execute([$slotNumber, $floor, $typeId]);
        jsonResponse(true, 'Slot added successfully.', ['id' => $db->lastInsertId()]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000)
            jsonResponse(false, 'Slot number already exists.');
        jsonResponse(false, 'Failed to add slot.');
    }

} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($data['id'] ?? 0);
    $status = $data['status'] ?? null;
    $floor = trim($data['floor'] ?? '');
    $typeId = (int) ($data['vehicle_type_id'] ?? 0);

    if (!$id)
        jsonResponse(false, 'Slot ID required.');

    $updates = [];
    $params = [];
    if ($status && in_array($status, ['available', 'booked', 'occupied'])) {
        $updates[] = 'status=?';
        $params[] = $status;
    }
    if ($floor) {
        $updates[] = 'floor=?';
        $params[] = $floor;
    }
    if ($typeId) {
        $updates[] = 'vehicle_type_id=?';
        $params[] = $typeId;
    }

    if (!$updates)
        jsonResponse(false, 'Nothing to update.');

    $params[] = $id;
    $db->prepare("UPDATE parking_slots SET " . implode(', ', $updates) . " WHERE id=?")->execute($params);
    jsonResponse(true, 'Slot updated.');

} elseif ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($data['id'] ?? 0);
    if (!$id)
        jsonResponse(false, 'Slot ID required.');

    // Check if slot is in use
    $check = $db->prepare("SELECT id FROM bookings WHERE slot_id=? AND status IN ('pending','confirmed') LIMIT 1");
    $check->execute([$id]);
    if ($check->fetch())
        jsonResponse(false, 'Cannot delete: slot has an active booking.');

    $db->prepare("DELETE FROM parking_slots WHERE id=?")->execute([$id]);
    jsonResponse(true, 'Slot deleted.');
} else {
    jsonResponse(false, 'Method not allowed');
}
