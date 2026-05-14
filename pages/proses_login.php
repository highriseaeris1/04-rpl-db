<?php
/**
 * proses_login.php - POST endpoint for login processing
 *
 * Validates CSRF, sanitizes input, verifies credentials
 * against rpl_db_admin.admins using bcrypt, then sets session.
 *
 * @package DBDashboard
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/LoginController.php';
