<?php
/**
 * Admin Dashboard Entry
 */
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
header("Location: dashboard.php");
exit;
