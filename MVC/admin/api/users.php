<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminUser.php");

$userModel = new AdminUser();
$roles = ['Customer', 'Seller', 'Manager', 'Administrator', 'Delivery Partner'];
$statuses = ['Active', 'Suspended'];

// form validation for add and edit
function readUser($id) {
	global $userModel, $roles, $statuses;
	$user = [
		'name' => validateText('userName', 'Name', 100, 2),
		'email' => validateEmail('userEmail'),
		'role' => validateChoice('userRole', 'role', $roles),
		'status' => validateChoice('userStatus', 'status', $statuses),
		'joined' => validateDate('userJoined', 'Joined date')
	];
	if ($userModel->emailTaken($user['email'], $id)) {
		addError('userEmail', 'This email is already used by another user');
	}
	stopIfErrors();
	return $user;
}

if ($method === 'GET') {
	$role = in_array($_GET['role'] ?? '', $roles) ? $_GET['role'] : 'All';
	$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
	success('', ['users' => $userModel->getUsers($role, $search), 'stats' => $userModel->getStats()]);

} else if ($method === 'POST') {
	$user = readUser(0);
	// the form has no password box, so a temporary password is shown once
	$password = 'Nc' . bin2hex(random_bytes(4)) . '7';
	$userModel->addUser($user['name'], $user['email'], $password, $user['role'], $user['status'], $user['joined']);
	addLog("Added user {$user['name']} ({$user['role']})");
	success("New user added. Temporary password (shown only once): $password", null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($userModel->findById($id));
	$user = readUser($id);
	if ($id == $admin['user_id'] && ($user['role'] !== 'Administrator' || $user['status'] !== 'Active')) {
		fail('You cannot change your own role or suspend yourself.', 409);
	}
	$userModel->updateUser($id, $user['name'], $user['email'], $user['role'], $user['status'], $user['joined']);
	addLog("Updated user {$user['name']}");
	success('User updated successfully.');

} else if ($method === 'PATCH') {   // suspend or reactivate
	$id = getId();
	$user = mustExist($userModel->findById($id));
	if ($id == $admin['user_id']) {
		fail('You cannot suspend your own account.', 409);
	}
	$status = validateChoice('status', 'status', $statuses);
	stopIfErrors();
	$userModel->setStatus($id, $status);
	$word = $status === 'Suspended' ? 'suspended' : 'reactivated';
	addLog("Account of {$user['name']} $word");
	success("{$user['name']}'s account has been $word.");

} else if ($method === 'DELETE') {
	$id = getId();
	$user = mustExist($userModel->findById($id));
	if ($id == $admin['user_id']) {
		fail('You cannot delete your own account.', 409);
	}
	$userModel->deleteUser($id);
	addLog("Deleted user {$user['name']}");
	success("{$user['name']} has been permanently deleted.");
}
fail('Invalid Request', 405);
