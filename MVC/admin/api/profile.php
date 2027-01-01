<?php
// profile.php, profile.php?action=password, profile.php?action=picture
require_once(__DIR__ . "/common.php");


$userModel = new User();
$id = $admin['user_id'];
$action = $_GET['action'] ?? '';

// deletes only pictures uploaded here (not the default one)
function deleteOldPicture($fileName) {
	if ($fileName && preg_match('/^u\d+_[a-f0-9]{16}\.(jpg|png|webp)$/', $fileName) && is_file(__DIR__ . "/../../storage/uploads/profiles/$fileName")) {
		unlink(__DIR__ . "/../../storage/uploads/profiles/$fileName");
	}
}

if ($method === 'GET') {
	$picture = $admin['profile_picture'];
	success('', [   // never send the password hash
		'name' => $admin['name'],
		'email' => $admin['email'],
		'phone' => $admin['phone'],
		'birth' => $admin['date_of_birth'],
		'address' => $admin['address'],
		'role' => $admin['role_name'],
		'joined' => $admin['joined_date'],
		'picture' => $picture && is_file(__DIR__ . "/../../storage/uploads/profiles/$picture") ? "../../storage/uploads/profiles/$picture" : null
	]);

} else if ($method === 'PUT' && $action === 'password') {
	// passwords are not trimmed: spaces are part of a password
	$current = is_string($input['currentPassword'] ?? null) ? $input['currentPassword'] : '';
	$new = is_string($input['newPassword'] ?? null) ? $input['newPassword'] : '';
	$confirm = is_string($input['confirmPassword'] ?? null) ? $input['confirmPassword'] : '';

	if (!password_verify($current, $admin['password_hash'])) {
		addError('currentPassword', 'Current password is incorrect');
	}
	if (strlen($new) < 8 || strlen($new) > 72) {
		addError('newPassword', 'Password must be 8 to 72 characters');
	} else if (!preg_match('/[0-9]/', $new)) {
		addError('newPassword', 'Password must contain at least one number');
	} else if ($new === $current) {
		addError('newPassword', 'New password must be different from the current password');
	}
	if ($confirm !== $new) {
		addError('confirmPassword', 'Passwords do not match');
	}
	stopIfErrors();

	$hash = password_hash($new, PASSWORD_DEFAULT);
	$userModel->setPassword($id, $hash);
	session_regenerate_id(true);
	$_SESSION['fingerprint'] = hash('sha256', $hash);   // other sessions are logged out
	addLog('Changed own password');
	success('Password changed successfully.');

} else if ($method === 'PUT') {
	$name = validateText('profileNameInput', 'Name', 100, 2);
	$email = validateEmail('profileEmailInput');
	$birth = validateDate('profileBirthInput', 'Date of birth');
	$address = validateText('profileAddressInput', 'Address', 255, 5);

	// Bangladesh mobile number, saved as +8801XXXXXXXXX
	$phone = value('profilePhoneInput');
	if (preg_match('/^(?:\+880|0)(1[0-9]{9})$/', $phone, $match)) {
		$phone = '+880' . $match[1];
	} else {
		addError('profilePhoneInput', 'Enter a valid number, for example +8801712345678');
	}
	if ($birth < '1950-01-01' || $birth > '2008-12-31') {
		addError('profileBirthInput', 'Date of birth must be between 1950 and 2008');
	}
	if ($userModel->emailTaken($email, $id)) {
		addError('profileEmailInput', 'This email is already used by another user');
	}
	stopIfErrors();

	$userModel->updateProfile($id, $name, $email, $phone, $birth, $address);
	addLog('Updated own profile');
	success('Profile updated successfully.');

} else if ($method === 'POST' && $action === 'picture') {
	// a file is sent as FormData, not JSON
	$file = $_FILES['picture'] ?? null;
	$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
	$message = '';

	if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
		$message = 'The upload failed. Choose an image smaller than 2 MB.';
	} else if ($file['size'] > 2 * 1024 * 1024) {
		$message = 'The image must be smaller than 2 MB';
	} else {
		// read the real type from the file; the name can lie
		$type = mime_content_type($file['tmp_name']);
		$size = @getimagesize($file['tmp_name']);
		if (!isset($allowed[$type]) || !$size) {
			$message = 'Choose a PNG, JPG or WEBP image';
		} else if ($size[0] > 4000 || $size[1] > 4000) {
			$message = 'The image is too large (maximum 4000 x 4000 pixels)';
		}
	}
	if ($message !== '') {
		fail($message, 422, ['picture' => $message]);
	}

	$fileName = 'u' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$type];   // our own name
	if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/../../storage/uploads/profiles/$fileName")) {
		fail('The picture could not be saved.', 500);
	}
	deleteOldPicture($admin['profile_picture']);
	$userModel->setPicture($id, $fileName);
	addLog('Changed profile picture');
	success('Profile picture saved.', null, 201);

} else if ($method === 'DELETE' && $action === 'picture') {
	deleteOldPicture($admin['profile_picture']);
	$userModel->setPicture($id, null);
	addLog('Removed profile picture');
	success('Profile picture removed.');
}
fail('Invalid Request', 405);
