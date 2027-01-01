<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminRevenue
{
	private $select = "SELECT report_id AS id, month_label AS month, revenue, order_count AS orders FROM monthly_reports";

	function getMonths() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " ORDER BY report_id");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function getTotals() {
		$revenue = 0;
		$orders = 0;
		foreach ($this->getMonths() as $row) {
			$revenue += $row['revenue'];
			$orders += $row['orders'];
		}
		$average = $orders > 0 ? round($revenue / $orders, 2) : 0;
		return ['revenue' => $revenue, 'orders' => $orders, 'average' => $average];
	}

	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE report_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function monthTaken($month, $exceptId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT report_id FROM monthly_reports WHERE month_label = ? AND report_id <> ?");
		$stmt->bind_param('si', $month, $exceptId);
		$stmt->execute();
		return $stmt->get_result()->num_rows > 0;
	}

	function addMonth($month, $revenue, $orders) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO monthly_reports (month_label, revenue, order_count) VALUES (?, ?, ?)");
		$stmt->bind_param('sdi', $month, $revenue, $orders);
		$stmt->execute();
	}

	function updateMonth($id, $month, $revenue, $orders) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE monthly_reports SET month_label = ?, revenue = ?, order_count = ? WHERE report_id = ?");
		$stmt->bind_param('sdii', $month, $revenue, $orders, $id);
		$stmt->execute();
	}

	function deleteMonth($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM monthly_reports WHERE report_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
