<?php
require_once(__DIR__ . "/../../db.php");

class User
{
	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.user_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	// returns the user if the email and password belong to an active account (any role)
	function loginCheck($email, $password) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.email = ?");
		$stmt->bind_param('s', $email);
		$stmt->execute();
		$user = $stmt->get_result()->fetch_assoc();

		if ($user && password_verify($password, $user['password_hash']) && $user['account_status'] === 'Active') {
			return $user;
		}
		return null;
	}

	function emailTaken($email, $exceptId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
		$stmt->bind_param('si', $email, $exceptId);
		$stmt->execute();
		return $stmt->get_result()->num_rows > 0;
	}

	// new account from the registration page: the user row and the profile row are saved together
	function register($data) {
		$db = new DBConn();
		$conn = $db->connect();
		$conn->begin_transaction();   // if the second insert fails, the first is not kept

		$hash = password_hash($data['password'], PASSWORD_DEFAULT);
		$stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, phone, role_id)
			VALUES (?, ?, ?, ?, (SELECT role_id FROM roles WHERE role_name = ?))");
		$stmt->bind_param('sssss', $data['name'], $data['email'], $hash, $data['phone'], $data['role']);
		$stmt->execute();
		$userId = $conn->insert_id;

		if ($data['role'] === 'Customer') {
			$stmt = $conn->prepare("INSERT INTO customer_profiles (user_id, address, student_status, university, student_id) VALUES (?, ?, ?, ?, ?)");
			$stmt->bind_param('issss', $userId, $data['address'], $data['studentStatus'], $data['university'], $data['studentId']);
		} else if ($data['role'] === 'Seller') {
			// waits as Pending until the administrator verifies it
			$today = date('Y-m-d');
			$stmt = $conn->prepare("INSERT INTO seller_profiles (user_id, applicant_name, applied_date, store_name, store_address, store_description) VALUES (?, ?, ?, ?, ?, ?)");
			$stmt->bind_param('isssss', $userId, $data['name'], $today, $data['storeName'], $data['address'], $data['storeInfo']);
		} else {
			$stmt = $conn->prepare("INSERT INTO delivery_partner_profiles (user_id, vehicle_type, delivery_area) VALUES (?, ?, ?)");
			$stmt->bind_param('iss', $userId, $data['vehicleType'], $data['deliveryArea']);
		}
		$stmt->execute();
		$conn->commit();
	}

	// used by registration: is this store name taken?
	function storeNameTaken($storeName) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT seller_id FROM seller_profiles WHERE store_name = ?");
		$stmt->bind_param('s', $storeName);
		$stmt->execute();
		return $stmt->get_result()->num_rows > 0;
	}

	function updateProfile($id, $name, $email, $phone, $birth, $address) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, date_of_birth = ?, address = ? WHERE user_id = ?");
		$stmt->bind_param('sssssi', $name, $email, $phone, $birth, $address, $id);
		$stmt->execute();
	}

	function setPicture($id, $fileName) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
		$stmt->bind_param('si', $fileName, $id);
		$stmt->execute();
	}

	function setPassword($id, $hash) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
		$stmt->bind_param('si', $hash, $id);
		$stmt->execute();
	}
}
