<?php
/**
 * API: Admin - Manage parking rates
 * GET → list rates
 * PUT → update rate for a vehicle type
 */
require_once __DIR__ . '/../config/helpers.php';

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin')
    jsonResponse(false, 'Admin access required');

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $db->query("
        SELECT pr.id, vt.name AS vehicle_type, pr.vehicle_type_id, pr.rate_per_hour, pr.updated_at
        FROM parking_rates pr
        JOIN vehicle_types vt ON pr.vehicle_type_id = vt.id
        ORDER BY pr.vehicle_type_id
    ")->fetchAll();
    jsonResponse(true, 'OK', ['rates' => $rows]);

} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = (int) ($data['id'] ?? 0);
    $rate = (float) ($data['rate_per_hour'] ?? -1);

    if (!$id || $rate < 0)
        jsonResponse(false, 'Valid ID and rate required.');

    $db->prepare("UPDATE parking_rates SET rate_per_hour=? WHERE id=?")->execute([$rate, $id]);
    jsonResponse(true, 'Rate updated successfully.');
} else {
    jsonResponse(false, 'Method not allowed');
}
