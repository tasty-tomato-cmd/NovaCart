<?php
require_once(__DIR__ . "/../../common/db.php");

// dashboard activities (type 'activity') and system logs (type 'log')
class ActivityLog
{
	private $select = "SELECT log_id AS id, description, time_label AS timeLabel,
		DATE(created_at) AS date, created_at AS createdAt, entry_type AS type FROM activity_logs";

	function getRecent() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " ORDER BY created_at DESC, log_id DESC LIMIT 8");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function getLogs() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " WHERE entry_type = 'log' ORDER BY created_at DESC, log_id DESC LIMIT 200");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE log_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function add($adminId, $type, $description, $timeLabel, $createdAt) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO activity_logs (admin_id, entry_type, description, time_label, created_at) VALUES (?, ?, ?, ?, ?)");
		$stmt->bind_param('issss', $adminId, $type, $description, $timeLabel, $createdAt);
		$stmt->execute();
	}

	function updateActivity($id, $description, $timeLabel) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE activity_logs SET description = ?, time_label = ? WHERE log_id = ?");
		$stmt->bind_param('ssi', $description, $timeLabel, $id);
		$stmt->execute();
	}

	function updateLog($id, $description, $date) {
		$db = new DBConn();
		$conn = $db->connect();
		// change the day, keep the clock time
		$stmt = $conn->prepare("UPDATE activity_logs SET description = ?, created_at = TIMESTAMP(?, TIME(created_at)) WHERE log_id = ?");
		$stmt->bind_param('ssi', $description, $date, $id);
		$stmt->execute();
	}

	function deleteEntry($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM activity_logs WHERE log_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
