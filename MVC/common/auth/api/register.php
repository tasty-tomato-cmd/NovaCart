<?php
// Public: creates a Customer, Seller or Delivery Partner account.
require_once(__DIR__ . "/../../response.php");


if ($method !== 'POST') {
	fail('Method not allowed.', 405);
}
if (!validToken()) {
	fail('Security token expired. Reload the page and try again.', 403);
}

// Administrator and Manager accounts can never be registered here
$role = validateChoice('role', 'account type', ['Customer', 'Seller', 'Delivery Partner']);
stopIfErrors();

$userModel = new User();

$data = ['role' => $role];
$data['name'] = validateText('fullName', 'Name', 100, 2);
$data['email'] = validateEmail('email');
if ($userModel->emailTaken($data['email'], 0)) {
	addError('email', 'This email is already used by another account');
}

// +8801XXXXXXXXX or 01XXXXXXXXX, always saved in the +880 form
if (preg_match('/^(\+880|0)(1[0-9]{9})$/', value('phone'), $match)) {
	$data['phone'] = '+880' . $match[2];
} else {
	addError('phone', 'Enter a valid number, for example +8801712345678');
}

// the password is read as typed (not trimmed)
$password = is_string($input['password'] ?? null) ? $input['password'] : '';
if (strlen($password) < 8 || strlen($password) > 72) {
	addError('password', 'Password must be 8 to 72 characters');
} else if (!preg_match('/[0-9]/', $password)) {
	addError('password', 'Password must contain at least one number');
}
if (($input['confirmPassword'] ?? null) !== $password) {
	addError('confirmPassword', 'Passwords do not match');
}
if (value('terms') !== 'Yes') {
	addError('terms', 'You must agree to the terms and conditions');
}
$data['password'] = $password;

if ($role === 'Customer') {
	$data['address'] = validateText('customerAddress', 'Address', 255, 5);
	$data['studentStatus'] = 'Not Student';
	$data['university'] = null;
	$data['studentId'] = null;
	if (value('isStudent') === 'Yes') {
		$data['studentStatus'] = 'Pending';
		$data['university'] = validateText('university', 'University', 120);
		$data['studentId'] = validateText('studentId', 'Student ID', 40, 4);
	}
	$message = 'Welcome to NovaCart, ' . $data['name'] . '! Your customer account has been created.';
} else if ($role === 'Seller') {
	$data['storeName'] = validateText('storeName', 'Store name', 100, 2);
	$data['address'] = validateText('sellerAddress', 'Store address', 255, 5);
	$data['storeInfo'] = validateText('storeInfo', 'Store information', 500, 5);
	if ($userModel->storeNameTaken($data['storeName'])) {
		addError('storeName', 'This store name is already taken');
	}
	$message = 'Thank you, ' . $data['name'] . '. Your store ' . $data['storeName']
		. ' has been submitted. An administrator will verify it before you can start selling.';
} else {
	$data['vehicleType'] = validateChoice('vehicleType', 'vehicle', ['Bicycle', 'Motorbike', 'Van']);
	$data['deliveryArea'] = validateText('deliveryArea', 'Delivery area', 120, 3);
	$message = 'Thank you, ' . $data['name'] . '. Your delivery partner account has been created.';
}

stopIfErrors();
$userModel->register($data);
success($message, null, 201);
