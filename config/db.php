<?php
/**
 * Database Configuration — Smart Parking Management System
 */

// ── Tab-aware session bootstrap ───────────────────────────────────────────────
// Must run before session_start() so every request (page & AJAX) uses the
// same session that belongs to this browser tab.
if (session_status() === PHP_SESSION_NONE) {
    $tabId = $_SERVER['HTTP_X_TAB_ID']   // AJAX requests send this header
        ?? $_GET['_tid']               // page loads carry it as query param
        ?? $_POST['_tid']              // form submissions carry it
        ?? '';
    if ($tabId && preg_match('/^[a-z0-9]+$/i', $tabId)) {
        session_name('SPSESS_' . $tabId);
    }
    session_start();
}
// ─────────────────────────────────────────────────────────────────────────────

define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_parking');
define('DB_USER', 'root');
define('DB_PASS', 'Abhishek@oracle_2005');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
