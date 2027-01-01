<?php
require_once(__DIR__ . "/../../session.php");

// AuthController.php                    login page (GET) and login (POST)
// AuthController.php?action=register    registration page
// AuthController.php?action=logout      logout (POST)
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'logout') {
	if ($method === 'POST' && validToken()) {
		session_unset();
		session_destroy();
		setcookie(session_name(), '', time() - 3600, $projectPath);
	}
	header("Location: AuthController.php");

} else if ($action === 'register') {
	require __DIR__ . '/../views/registration.php';

} else if ($method === 'POST') {
	if (!validToken()) {
		header("Location: AuthController.php");
		exit();
	}

	$email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
	$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

	$userModel = new User();
	$user = $userModel->loginCheck($email, $password);

	if ($user === null) {
		sleep(1);   // slows down password guessing
		$_SESSION['login_error'] = "Incorrect email or password";
		$_SESSION['login_email'] = $email;
		header("Location: AuthController.php");
		exit();
	}

	// "Remember my email" cookie (30 days, email only)
	$time = isset($_POST['remember']) ? time() + 3600 * 24 * 30 : time() - 3600;
	setcookie("novacart_email", $email, ['expires' => $time, 'path' => $projectPath, 'httponly' => true, 'samesite' => 'Lax']);

	session_regenerate_id(true);   // new session id after login
	$_SESSION['user_id'] = $user['user_id'];
	$_SESSION['fingerprint'] = hash('sha256', $user['password_hash']);

	// each role has its own folder and controller
	$homePages = [
		'Administrator' => '../../../admin/controllers/AdminController.php',
		'Customer' => '../../../customer/controllers/CustomerController.php',
		'Seller' => '../../../seller/controllers/SellerController.php',
		'Manager' => '../../../manager/controllers/ManagerController.php',
		'Delivery Partner' => '../../../delivery/controllers/DeliveryController.php'
	];
	header("Location: " . $homePages[$user['role_name']]);

} else {
	// a logged in administrator goes straight to the panel
	if (currentUser('Administrator') !== null) {
		header("Location: ../../../admin/controllers/AdminController.php");
		exit();
	}
	$remembered = $_COOKIE['novacart_email'] ?? '';
	$remember = $remembered !== '';
	$email = $_SESSION['login_email'] ?? $remembered;
	$error = $_SESSION['login_error'] ?? '';
	unset($_SESSION['login_error'], $_SESSION['login_email']);
	require __DIR__ . '/../views/login.php';
}
