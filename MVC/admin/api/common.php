<?php
// Included by the admin API files: administrator check, token check, admin helpers.
require_once(__DIR__ . "/../../common/response.php");
require_once(__DIR__ . "/../models/ActivityLog.php");


// only a logged in administrator, and every change needs the token
$admin = currentUser('Administrator');
if ($admin === null) {
	fail('Please log in again.', 401);
}
if ($method !== 'GET' && !validToken()) {
	fail('Security token expired. Reload the page and try again.', 403);
}

// id from the address: users.php?id=3
function getId() {
	$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
	if (!$id) {
		fail('Missing or invalid id.', 400);
	}
	return $id;
}

// stop if the record does not exist
function mustExist($record) {
	if (!$record) {
		fail('Record not found. It may already have been deleted.', 404);
	}
	return $record;
}

function addLog($description) {
	global $admin;
	$activityModel = new ActivityLog();
	$activityModel->add($admin['user_id'], 'log', mb_substr($description, 0, 255), null, date('Y-m-d H:i:s'));
}
