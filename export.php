<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/export_helper.php';
require_login();

$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : null;

// Trigger download immediately
export_attendance_xlsx($session_id ?: null);
