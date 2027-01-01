<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminNotification.php");

$notificationModel = new AdminNotification();
$adminId = $admin['user_id'];

function readNotification() {
	$note = [
		'message' => validateText('notificationMessage', 'Notification', 255),
		'date' => validateDate('notificationDate', 'Date'),
		'isRead' => validateChoice('notificationStatus', 'status', ['Read', 'Unread']) === 'Read' ? 1 : 0
	];
	stopIfErrors();
	return $note;
}

if ($method === 'GET') {
	success('', ['notifications' => $notificationModel->getByUser($adminId), 'unread' => $notificationModel->countUnread($adminId)]);

} else if ($method === 'POST') {
	$n = readNotification();
	$notificationModel->addNotification($adminId, $n['message'], $n['date'], $n['isRead']);
	addLog('Added a notification');
	success('Notification added.', null, 201);

} else if ($method === 'PUT') {
	$note = mustExist($notificationModel->findById(getId(), $adminId));
	$n = readNotification();
	$notificationModel->updateNotification($note['id'], $n['message'], $n['date'], $n['isRead']);
	addLog('Updated a notification');
	success('Notification updated.');

} else if ($method === 'PATCH') {   // mark read or unread
	$note = mustExist($notificationModel->findById(getId(), $adminId));
	$status = validateChoice('status', 'status', ['Read', 'Unread']);
	stopIfErrors();
	$notificationModel->setRead($note['id'], $status === 'Read' ? 1 : 0);
	success('Notification marked as ' . strtolower($status) . '.');

} else if ($method === 'DELETE') {
	$note = mustExist($notificationModel->findById(getId(), $adminId));
	$notificationModel->deleteNotification($note['id']);
	addLog('Deleted a notification');
	success('Notification deleted.');
}
fail('Invalid Request', 405);
