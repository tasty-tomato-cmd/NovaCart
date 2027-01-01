<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminSeller.php");
require_once(__DIR__ . "/../models/AdminProduct.php");
require_once(__DIR__ . "/../models/AdminNotification.php");
require_once(__DIR__ . "/../models/AdminUser.php");

if ($method === 'GET') {
	$userModel = new AdminUser();
	$sellerModel = new AdminSeller();
	$productModel = new AdminProduct();
	$activityModel = new ActivityLog();
	$notificationModel = new AdminNotification();

	success('', [
		'users' => $userModel->getStats(),
		'sellers' => $sellerModel->getStats(),
		'products' => $productModel->getStats(),
		'activities' => $activityModel->getRecent(),
		'unread' => $notificationModel->countUnread($admin['user_id'])
	]);
}
fail('Invalid Request', 405);
