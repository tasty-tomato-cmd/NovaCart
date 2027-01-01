<?php
require_once(__DIR__ . "/../../common/db.php");

// Reported products: one table row = one report + its product
class AdminProduct
{
	private $select = "SELECT pr.report_id AS id, p.product_id AS productId, p.product_name AS name,
		s.store_name AS seller, p.price, pr.reason, pr.report_date AS date, p.moderation_status AS status,
		p.added_by_admin AS addedByAdmin
		FROM product_reports pr
		JOIN products p ON p.product_id = pr.product_id
		JOIN seller_profiles s ON s.seller_id = p.seller_id";

	function getReports() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query($this->select . " ORDER BY pr.report_date DESC, pr.report_id DESC");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function findById($reportId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare($this->select . " WHERE pr.report_id = ?");
		$stmt->bind_param('i', $reportId);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function getStats() {
		$stats = ['total' => 0, 'Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Removed' => 0];
		foreach ($this->getReports() as $report) {
			$stats['total']++;
			$stats[$report['status']]++;
		}
		return $stats;
	}

	// uses the seller's product if it exists, otherwise creates it, then adds the report
	function addReport($sellerId, $name, $price, $reason, $date, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$conn->begin_transaction();   // both inserts succeed, or neither

		$stmt = $conn->prepare("SELECT product_id FROM products WHERE seller_id = ? AND product_name = ? LIMIT 1");
		$stmt->bind_param('is', $sellerId, $name);
		$stmt->execute();
		$product = $stmt->get_result()->fetch_assoc();

		if ($product) {
			$productId = $product['product_id'];
			$stmt = $conn->prepare("UPDATE products SET price = ?, moderation_status = ? WHERE product_id = ?");
			$stmt->bind_param('dsi', $price, $status, $productId);
			$stmt->execute();
		} else {
			$stmt = $conn->prepare("INSERT INTO products (seller_id, product_name, price, moderation_status, added_by_admin) VALUES (?, ?, ?, ?, 1)");
			$stmt->bind_param('isds', $sellerId, $name, $price, $status);
			$stmt->execute();
			$productId = $conn->insert_id;
		}

		$stmt = $conn->prepare("INSERT INTO product_reports (product_id, reason, report_date) VALUES (?, ?, ?)");
		$stmt->bind_param('iss', $productId, $reason, $date);
		$stmt->execute();
		$conn->commit();
	}

	function updateReport($reportId, $productId, $sellerId, $name, $price, $reason, $date, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$conn->begin_transaction();

		$stmt = $conn->prepare("UPDATE products SET seller_id = ?, product_name = ?, price = ?, moderation_status = ? WHERE product_id = ?");
		$stmt->bind_param('isdsi', $sellerId, $name, $price, $status, $productId);
		$stmt->execute();

		$stmt = $conn->prepare("UPDATE product_reports SET reason = ?, report_date = ? WHERE report_id = ?");
		$stmt->bind_param('ssi', $reason, $date, $reportId);
		$stmt->execute();
		$conn->commit();
	}

	function setStatus($productId, $status) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE products SET moderation_status = ? WHERE product_id = ?");
		$stmt->bind_param('si', $status, $productId);
		$stmt->execute();
	}

	// deletes the report; the product stays unless the admin created it and nothing uses it
	function deleteReport($report) {
		$db = new DBConn();
		$conn = $db->connect();
		$conn->begin_transaction();
		$reportId = $report['id'];
		$productId = $report['productId'];

		$stmt = $conn->prepare("DELETE FROM product_reports WHERE report_id = ?");
		$stmt->bind_param('i', $reportId);
		$stmt->execute();

		$stmt = $conn->prepare("SELECT
			(SELECT COUNT(*) FROM product_reports WHERE product_id = ?) AS reports,
			(SELECT COUNT(*) FROM order_items WHERE product_id = ?) + (SELECT COUNT(*) FROM cart_items WHERE product_id = ?) AS used");
		$stmt->bind_param('iii', $productId, $productId, $productId);
		$stmt->execute();
		$count = $stmt->get_result()->fetch_assoc();

		if ($count['reports'] == 0) {
			if ($report['addedByAdmin'] && $count['used'] == 0) {
				$stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
			} else {
				$stmt = $conn->prepare("UPDATE products SET moderation_status = 'Approved' WHERE product_id = ? AND moderation_status = 'Pending'");
			}
			$stmt->bind_param('i', $productId);
			$stmt->execute();
		}
		$conn->commit();
	}
}
