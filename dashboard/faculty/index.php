<?php
/**
 * Faculty Dashboard Entry
 */
require_once __DIR__ . '/../../includes/auth.php';
require_login(['faculty']);
header("Location: dashboard.php");
exit;
