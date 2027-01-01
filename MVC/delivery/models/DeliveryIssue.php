<?php

class DeliveryIssue
{
    private $conn;
    private $partnerId;

    public function __construct($conn, $partnerId)
    {
        $this->conn = $conn;
        $this->partnerId = $partnerId;
    }

    public function all()
    {
        $stmt = $this->conn->prepare("SELECT i.issue_id AS id,i.delivery_id AS deliveryId,i.issue_type AS type,i.description,i.reported_at AS date
            FROM delivery_issues i JOIN deliveries d ON d.delivery_id=i.delivery_id WHERE d.partner_id=? ORDER BY i.issue_id DESC");
        $stmt->bind_param("i", $this->partnerId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function find($id)
    {
        $stmt = $this->conn->prepare("SELECT i.issue_id AS id,i.delivery_id AS deliveryId,i.issue_type AS type,i.description,i.reported_at AS date
            FROM delivery_issues i JOIN deliveries d ON d.delivery_id=i.delivery_id WHERE i.issue_id=? AND d.partner_id=?");
        $stmt->bind_param("ii", $id, $this->partnerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function create($data)
    {
        $stmt = $this->conn->prepare("INSERT INTO delivery_issues (delivery_id,issue_type,description)
            SELECT delivery_id,?,? FROM deliveries WHERE delivery_id=? AND partner_id=?");
        $stmt->bind_param("ssii", $data["type"], $data["description"], $data["deliveryId"], $this->partnerId);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new DomainException("Choose one of your deliveries.");
        }
        return $this->conn->insert_id;
    }

    public function update($id, $data)
    {
        $delivery = new Delivery($this->conn, $this->partnerId);
        if (!$delivery->find($data["deliveryId"])) {
            throw new DomainException("Choose one of your deliveries.");
        }
        $stmt = $this->conn->prepare("UPDATE delivery_issues i JOIN deliveries d ON d.delivery_id=i.delivery_id
            SET i.delivery_id=?,i.issue_type=?,i.description=? WHERE i.issue_id=? AND d.partner_id=?");
        $stmt->bind_param("issii", $data["deliveryId"], $data["type"], $data["description"], $id, $this->partnerId);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE i FROM delivery_issues i JOIN deliveries d ON d.delivery_id=i.delivery_id
            WHERE i.issue_id=? AND d.partner_id=?");
        $stmt->bind_param("ii", $id, $this->partnerId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}
