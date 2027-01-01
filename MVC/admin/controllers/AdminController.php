<?php
// Opens the Admin Panel page.
require_once(__DIR__ . "/../../common/session.php");
require_once(__DIR__ . "/../models/AdminSetting.php");

// only a logged in administrator may see this page
$admin = currentUser('Administrator');
if ($admin === null) {
	header("Location: ../../common/auth/controllers/AuthController.php");
	exit();
}
header('Cache-Control: no-store');   // Back button cannot show it after logout
$csrfToken = $_SESSION['csrf'];
$settingModel = new AdminSetting();
$commission = $settingModel->getCommission();

require __DIR__ . '/../views/index.php';
