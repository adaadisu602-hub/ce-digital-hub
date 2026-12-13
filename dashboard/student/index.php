<?php
/**
 * Student Dashboard Entry
 */
require_once __DIR__ . '/../../includes/auth.php';
require_login(['student']);
header("Location: dashboard.php");
exit;
