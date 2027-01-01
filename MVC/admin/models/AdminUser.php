<?php
// User Management queries
require_once(__DIR__ . "/../../common/auth/models/User.php");

class AdminUser extends User
{
	// $role can be 'All', $search can be empty
	function getUsers($role, $search) {
		$db = new DBConn();
		$conn = $db->connect();
		$like = '%' . addcslashes($search, '%_\\') . '%';
		$stmt = $conn->prepare("SELECT u.user_id AS id, u.name, u.email, r.role_name AS role, u.account_status AS status, u.joined_date AS joined
			FROM users u JOIN roles r ON r.role_id = u.role_id
			WHERE (? = 'All' OR r.role_name = ?) AND (u.name LIKE ? OR u.email LIKE ?)
			ORDER BY u.user_id");
		$stmt->bind_param('ssss', $role, $role, $like, $like);
		$stmt->execute();
		return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
	}

	// numbers for the four cards
	function getStats() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query("SELECT COUNT(*) AS total,
			SUM(r.role_name = 'Seller') AS sellers,
			SUM(u.account_status = 'Active') AS active,
			SUM(u.account_status = 'Suspended') AS suspended
			FROM users u JOIN roles r ON r.role_id = u.role_id");
		return array_map('intval', $result->fetch_assoc());
	}

	function addUser($name, $email, $password, $role, $status, $joined) {
		$db = new DBConn();
		$conn = $db->connect();
		$hash = password_hash($password, PASSWORD_DEFAULT);
		$stmt = $conn->prepare("INSERT INTO users (name, email, password_hash, role_id, account_status, joined_date)
			VALUES (?, ?, ?, (SELECT role_id FROM roles WHERE role_name = ?), ?, ?)");
		$stmt->bind_param('ssssss', $name, $email, $hash, $role, $status, $joined);
		$stmt->execute();
		$this->addProfile($conn, $conn->insert_id, $role);
	}

	function updateUser($id, $name, $email, $role, $status, $joined) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role_id = (SELECT role_id FROM roles WHERE role_name = ?),
			account_status = ?, joined_date = ? WHERE user_id = ?");
		$stmt->bind_param('sssssi', $name, $email, $role, $status, $joined, $id);
		$stmt->execute();
		$this->addProfile($conn, $id, $role);
	}

	// Customers and delivery partners also have a profile row (ER diagram)
	private function addProfile($conn, $userId, $role) {
		if ($role === 'Customer') {
			$stmt = $conn->prepare("INSERT IGNORE INTO customer_profiles (user_id) VALUES (?)");
		} else if ($role === 'Delivery Partner') {
			$stmt = $conn->prepare("INSERT IGNORE INTO delivery_partner_profiles (user_id) VALUES (?)");
		} else {
			return;
		}
		$stmt->bind_param('i', $userId);
		$stmt->execute();
	}

	function setStatus($id, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE users SET account_status = ? WHERE user_id = ?");
		$stmt->bind_param('si', $status, $id);
		$stmt->execute();
	}

	function deleteUser($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
