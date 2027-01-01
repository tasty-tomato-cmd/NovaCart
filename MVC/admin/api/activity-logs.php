<?php
// activity-logs.php (dashboard) and activity-logs.php?type=log (System Logs)
require_once(__DIR__ . "/common.php");


$activityModel = new ActivityLog();
$isLog = ($_GET['type'] ?? '') === 'log';

// empty or "Just now" means: work the time out from the saved date
function readTime() {
	$time = value('activityTime');
	if (mb_strlen($time) > 40) {
		addError('activityTime', 'Time must be at most 40 characters');
	}
	return ($time === '' || strcasecmp($time, 'Just now') === 0) ? null : $time;
}

if ($method === 'GET') {
	success('', ['entries' => $isLog ? $activityModel->getLogs() : $activityModel->getRecent()]);

} else if ($method === 'POST' && $isLog) {
	$description = validateText('logDescription', 'Description', 255);
	$date = validateDate('logDate', 'Date');
	stopIfErrors();
	$activityModel->add($admin['user_id'], 'log', $description, null, $date . ' ' . date('H:i:s'));
	success('Log entry added.', null, 201);

} else if ($method === 'POST') {
	$description = validateText('activityText', 'Activity', 255);
	$time = readTime();
	stopIfErrors();
	$activityModel->add($admin['user_id'], 'activity', $description, $time, date('Y-m-d H:i:s'));
	success('Activity added successfully.', null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($activityModel->findById($id));
	if ($isLog) {
		$description = validateText('logDescription', 'Description', 255);
		$date = validateDate('logDate', 'Date');
		stopIfErrors();
		$activityModel->updateLog($id, $description, $date);
		success('Log entry updated.');
	}
	$description = validateText('activityText', 'Activity', 255);
	$time = readTime();
	stopIfErrors();
	$activityModel->updateActivity($id, $description, $time);
	success('Activity updated successfully.');

} else if ($method === 'DELETE') {
	$id = getId();
	mustExist($activityModel->findById($id));
	$activityModel->deleteEntry($id);
	success($isLog ? 'Log entry deleted.' : 'Activity deleted.');
}
fail('Invalid Request', 405);
