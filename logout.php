<?php
require_once __DIR__ . '/config/helpers.php'; // boots tab-aware session
session_destroy();
header('Location: /Smart Parking Management System/login.php');
exit;
