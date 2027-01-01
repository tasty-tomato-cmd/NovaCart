<?php

class CustomerProfileRecord
{
    private $conn;
    private $userId;

    public function __construct($conn, $userId)
    {
        $this->conn = $conn;
        $this->userId = $userId;
    }

    public function all()
    {
        $sql = "SELECT address_id AS id, label, name, phone, address FROM customer_addresses WHERE user_id=? ORDER BY id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function find($id)
    {
        $sql = "SELECT address_id AS id, label, name, phone, address FROM customer_addresses WHERE address_id=? AND user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function create($data)
    {
        $sql = "INSERT INTO customer_addresses (user_id, label, name, phone, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("issss", $this->userId, $data["label"], $data["name"], $data["phone"], $data["address"]);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function update($id, $data)
    {
        $sql = "UPDATE customer_addresses SET label=?, name=?, phone=?, address=? WHERE address_id=? AND user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssssii", $data["label"], $data["name"], $data["phone"], $data["address"], $id, $this->userId);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM customer_addresses WHERE address_id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}
