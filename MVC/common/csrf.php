<?php
// secret token against CSRF
if (empty($_SESSION['csrf'])) {
	$_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function validToken() {
	$sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
	return is_string($sent) && hash_equals($_SESSION['csrf'], $sent);
}
