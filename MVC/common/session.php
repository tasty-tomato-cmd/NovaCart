<?php
// Included first by every controller, view and api file.
require_once(__DIR__ . "/auth/models/User.php");

date_default_timezone_set("Asia/Dhaka");
ini_set('display_errors', '0');   // errors go to the log, not the browser

// security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");

// secure session cookie
ini_set('session.use_strict_mode', '1');
// cut the folders of a page off the address to get the project folder
$projectPath = preg_replace('#(admin|customer|seller|manager|delivery|common)/(auth/)?(controllers|api|views)/.*$#', '', $_SERVER['SCRIPT_NAME']);
session_name('NOVACARTSESSID');
session_set_cookie_params([
	'path' => $projectPath,
	'httponly' => true,           // JavaScript cannot read it
	'samesite' => 'Strict',       // not sent from other websites
	'secure' => !empty($_SERVER['HTTPS'])
]);
session_start();

// log out after 30 minutes without activity
if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 1800) {
	$_SESSION = [];
	session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();

require_once(__DIR__ . "/csrf.php");

// Returns the logged in user if he has this role, or null.
// Checked in the database every time, so a suspended user is out at once.
function currentUser($role) {
	if (!isset($_SESSION['user_id'])) {
		return null;
	}
	$userModel = new User();
	$user = $userModel->findById($_SESSION['user_id']);
	if ($user && $user['role_name'] === $role && $user['account_status'] === 'Active'
		&& hash_equals($_SESSION['fingerprint'], hash('sha256', $user['password_hash']))) {
		return $user;
	}
	return null;
}

// escape text before printing it in HTML (XSS)
function e($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
