<?php
require_once(__DIR__ . "/../../common/db.php");

class AdminCategory
{
	function getCategories() {
		$db = new DBConn();
		$conn = $db->connect();
		$result = $conn->query("SELECT category_id AS id, category_name AS name FROM categories ORDER BY category_id");
		return $result->fetch_all(MYSQLI_ASSOC);
	}

	function findById($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT category_id AS id, category_name AS name FROM categories WHERE category_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
		return $stmt->get_result()->fetch_assoc();
	}

	function nameTaken($name, $exceptId) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("SELECT category_id FROM categories WHERE category_name = ? AND category_id <> ?");
		$stmt->bind_param('si', $name, $exceptId);
		$stmt->execute();
		return $stmt->get_result()->num_rows > 0;
	}

	function addCategory($name) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
		$stmt->bind_param('s', $name);
		$stmt->execute();
	}

	function updateCategory($id, $name) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("UPDATE categories SET category_name = ? WHERE category_id = ?");
		$stmt->bind_param('si', $name, $id);
		$stmt->execute();
	}

	function deleteCategory($id) {
		$db = new DBConn();
		$conn = $db->connect();
		$stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
		$stmt->bind_param('i', $id);
		$stmt->execute();
	}
}
