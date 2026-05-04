<?php
// index.php — redirect to admin dashboard (or login)
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) {
    header('Location: admin.php');
} else {
    header('Location: login.php');
}
exit;
