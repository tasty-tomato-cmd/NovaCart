<?php
// Used by every API file: JSON answers and validation.
require_once(__DIR__ . "/session.php");

header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
$errors = [];

// database errors become a safe message
set_exception_handler(function ($e) {
	error_log($e->getMessage());
	if ($e->getCode() === 1062) {
		fail('A record with the same unique value already exists.', 409);
	} else if ($e->getCode() === 1451) {
		fail('This record is used by other data (for example orders or products), so it cannot be deleted.', 409);
	}
	fail('Database error.', 500);
});

function reply($success, $message, $data, $status, $errors) {
	http_response_code($status);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(['success' => $success, 'message' => $message, 'data' => $data, 'errors' => (object) $errors], JSON_UNESCAPED_UNICODE);
	exit();
}
function success($message, $data = null, $status = 200) {
	reply(true, $message, $data, $status, []);
}
function fail($message, $status = 400, $errors = []) {
	reply(false, $message, null, $status, $errors);
}

// JSON sent by JavaScript
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
	$input = [];
}

// ---- validation: errors are saved by field name ----
function value($field) {
	global $input;
	$value = $input[$field] ?? '';
	return is_scalar($value) ? trim((string) $value) : '';
}
function addError($field, $message) {
	global $errors;
	if (!isset($errors[$field])) {
		$errors[$field] = $message;
	}
}
function validateText($field, $label, $max, $min = 1) {
	$value = value($field);
	if ($value === '') {
		addError($field, "$label must be filled out");
	} else if (mb_strlen($value) < $min) {
		addError($field, "$label must be at least $min characters");
	} else if (mb_strlen($value) > $max) {
		addError($field, "$label must be at most $max characters");
	}
	return $value;
}
function validateEmail($field) {
	$value = strtolower(value($field));
	if (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 150) {
		addError($field, 'Enter a valid email address');
	}
	return $value;
}
function validateDate($field, $label) {
	$value = value($field);
	$date = DateTime::createFromFormat('!Y-m-d', $value);
	if (!$date || $date->format('Y-m-d') !== $value) {
		addError($field, "$label must be a valid date");
	}
	return $value;
}
function validateNumber($field, $label, $min, $max) {
	$value = value($field);
	if (!is_numeric($value) || $value < $min || $value > $max) {
		addError($field, "$label must be a number between $min and $max");
	}
	return (float) $value;
}
function validateChoice($field, $label, $allowed) {
	$value = value($field);
	if (!in_array($value, $allowed, true)) {
		addError($field, "Choose a valid $label");
	}
	return $value;
}
function stopIfErrors() {
	global $errors;
	if (!empty($errors)) {
		fail('Please correct the marked fields.', 422, $errors);
	}
}
