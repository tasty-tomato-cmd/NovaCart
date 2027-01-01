<?php

class ShoppingNote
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
        $sql = "SELECT note_id AS id, note FROM customer_notes WHERE user_id=? ORDER BY id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function find($id)
    {
        $sql = "SELECT note_id AS id, note FROM customer_notes WHERE note_id=? AND user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function create($data)
    {
        $sql = "INSERT INTO customer_notes (user_id, note) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("is", $this->userId, $data["note"]);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function update($id, $data)
    {
        $sql = "UPDATE customer_notes SET note=? WHERE note_id=? AND user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sii", $data["note"], $id, $this->userId);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM customer_notes WHERE note_id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}
