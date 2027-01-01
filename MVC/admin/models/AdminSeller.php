<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminSeller
{
	private $select = "SELECT seller_id AS id, store_name AS storeName, applicant_name AS owner,
		applied_date AS date, store_description AS info, verification_status AS status FROM seller_profiles";

	function getSellers() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " ORDER BY applied_date DESC, seller_id DESC");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE seller_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	// id of the store with this name, or null
	function findIdByName($storeName) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT seller_id FROM seller_profiles WHERE store_name = ?");
		$stmt->bind_param('s', $storeName);
		$stmt->execute();
		$row = $stmt->get_result()->fetch_assoc();
		return $row ? $row['seller_id'] : null;
	}

	function getStats() {
		$stats = ['Pending' => 0, 'Verified' => 0, 'Rejected' => 0];
		foreach ($this->getSellers() as $seller) {
			$stats[$seller['status']]++;
		}
		return $stats;
	}

	function addSeller($storeName, $owner, $date, $info, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO seller_profiles (store_name, applicant_name, applied_date, store_description, verification_status) VALUES (?, ?, ?, ?, ?)");
		$stmt->bind_param('sssss', $storeName, $owner, $date, $info, $status);
		$stmt->execute();
	}

	function updateSeller($id, $storeName, $owner, $date, $info, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE seller_profiles SET store_name = ?, applicant_name = ?, applied_date = ?, store_description = ?, verification_status = ? WHERE seller_id = ?");
		$stmt->bind_param('sssssi', $storeName, $owner, $date, $info, $status, $id);
		$stmt->execute();
	}

	function setStatus($id, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE seller_profiles SET verification_status = ? WHERE seller_id = ?");
		$stmt->bind_param('si', $status, $id);
		$stmt->execute();
	}

	function deleteSeller($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM seller_profiles WHERE seller_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
