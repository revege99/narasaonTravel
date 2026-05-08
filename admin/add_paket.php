<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

requireAdminLogin();

header('Location: dashboard.php?tab=armada');
exit;
