<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminNotification
{
	private $select = "SELECT notification_id AS id, message, DATE(created_at) AS date,
		IF(is_read, 'Read', 'Unread') AS status FROM notifications";

	function getByUser($userId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC");
		$stmt->bind_param('i', $userId);
		$stmt->execute();
		return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
	}

	function countUnread($userId) {
		$count = 0;
		foreach ($this->getByUser($userId) as $note) {
			if ($note['status'] === 'Unread') {
				$count++;
			}
		}
		return $count;
	}

	// only a notification of this user
	function findById($id, $userId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE notification_id = ? AND user_id = ?");
		$stmt->bind_param('ii', $id, $userId);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function addNotification($userId, $message, $date, $isRead) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO notifications (user_id, message, created_at, is_read) VALUES (?, ?, ?, ?)");
		$stmt->bind_param('issi', $userId, $message, $date, $isRead);
		$stmt->execute();
	}

	function updateNotification($id, $message, $date, $isRead) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE notifications SET message = ?, created_at = ?, is_read = ? WHERE notification_id = ?");
		$stmt->bind_param('ssii', $message, $date, $isRead, $id);
		$stmt->execute();
	}

	function setRead($id, $isRead) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE notifications SET is_read = ? WHERE notification_id = ?");
		$stmt->bind_param('ii', $isRead, $id);
		$stmt->execute();
	}

	function deleteNotification($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM notifications WHERE notification_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
