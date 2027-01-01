<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminSetting
{
	function getCommission() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'commission_percent'");
		$row = $result->fetch_assoc();
		return $row ? $row['setting_value'] : '10';
	}

	function saveCommission($value) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO platform_settings (setting_key, setting_value) VALUES ('commission_percent', ?)
			ON DUPLICATE KEY UPDATE setting_value = ?");
		$stmt->bind_param('ss', $value, $value);
		$stmt->execute();
	}
}
