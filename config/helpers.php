<?php
/**
 * Shared helper functions — Smart Parking Management System
 * Supports tab-specific sessions via _tid parameter / X-Tab-Id header
 */
require_once __DIR__ . '/db.php';


function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        $tid = $_GET['_tid'] ?? $_POST['_tid'] ?? '';
        $suffix = $tid ? ('?_tid=' . urlencode($tid)) : '';
        header('Location: /Smart Parking Management System/login.php' . $suffix);
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        redirect('/Smart Parking Management System/user/dashboard.php');
    }
}

function redirect(string $url): void
{
    // Preserve the tab ID across PHP redirects
    $tid = $_GET['_tid'] ?? $_POST['_tid'] ?? '';
    if ($tid) {
        $sep = str_contains($url, '?') ? '&' : '?';
        $url .= $sep . '_tid=' . urlencode($tid);
    }
    header("Location: $url");
    exit;
}

function jsonResponse(bool $success, string $message, array $data = []): void
{
    // Discard any buffered output (e.g. PHP warnings) so JSON is clean
    while (ob_get_level())
        ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

function sanitize(string $val): string
{
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}
