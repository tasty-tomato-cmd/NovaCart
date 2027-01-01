<?php

class UserNotifications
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
        $stmt = $this->conn->prepare("SELECT notification_id AS id,message,DATE(created_at) AS date,
            IF(is_read=1,'Read','Unread') AS status FROM notifications WHERE user_id=? ORDER BY notification_id DESC");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    // $status is Read, Unread or Deleted
    public function setStatus($id, $status)
    {
        $stmt = $this->conn->prepare("SELECT notification_id FROM notifications WHERE notification_id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            return false;
        }
        if ($status === "Deleted") {
            $stmt = $this->conn->prepare("DELETE FROM notifications WHERE notification_id=?");
            $stmt->bind_param("i", $id);
        } else {
            $read = $status === "Read" ? 1 : 0;
            $stmt = $this->conn->prepare("UPDATE notifications SET is_read=? WHERE notification_id=?");
            $stmt->bind_param("ii", $read, $id);
        }
        $stmt->execute();
        return true;
    }

    public function markAll()
    {
        $stmt = $this->conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
    }
}
