<?php
/**
 * Tab-specific session bootstrap — auto-prepended to every PHP file via .htaccess.
 * Uses output buffering so any PHP warnings (e.g. duplicate session_start calls)
 * are captured and never corrupt JSON API responses.
 */

// Start output buffer immediately — captures any stray warning output
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    $raw = $_GET['_tid']
        ?? $_POST['_tid']
        ?? ($_SERVER['HTTP_X_TAB_ID'] ?? '');

    $tid = preg_replace('/[^a-zA-Z0-9]/', '', $raw);
    if ($tid) {
        session_name('SP_' . substr($tid, 0, 24));
    }
    session_start();
}

// Suppress duplicate session_start() warnings from individual PHP files
error_reporting(error_reporting() & ~E_WARNING & ~E_NOTICE);
