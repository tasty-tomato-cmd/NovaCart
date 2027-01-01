<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminCoupon
{
	private $select = "SELECT coupon_id AS id, code, discount_type AS type, discount_value AS value, expiry_date AS expiry FROM coupons";

	function getCoupons() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " ORDER BY coupon_id");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE coupon_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function codeTaken($code, $exceptId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT coupon_id FROM coupons WHERE code = ? AND coupon_id <> ?");
		$stmt->bind_param('si', $code, $exceptId);
		$stmt->execute();
		return $stmt->get_result()->num_rows > 0;
	}

	function addCoupon($code, $type, $value, $expiry) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, discount_value, expiry_date) VALUES (?, ?, ?, ?)");
		$stmt->bind_param('ssds', $code, $type, $value, $expiry);
		$stmt->execute();
	}

	function updateCoupon($id, $code, $type, $value, $expiry) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE coupons SET code = ?, discount_type = ?, discount_value = ?, expiry_date = ? WHERE coupon_id = ?");
		$stmt->bind_param('ssdsi', $code, $type, $value, $expiry, $id);
		$stmt->execute();
	}

	function deleteCoupon($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM coupons WHERE coupon_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
