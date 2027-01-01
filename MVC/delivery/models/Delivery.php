<?php

class Delivery
{
    private $conn;
    private $partnerId;
    private const FIELDS = "delivery_id AS id,order_id AS orderId,customer_name AS customer,phone,address,
        COALESCE(instructions,'') AS instructions,cod,
        CASE delivery_status WHEN 'Assigned' THEN 'pending' WHEN 'Picked Up' THEN 'picked-up'
            WHEN 'Out for Delivery' THEN 'out-for-delivery' WHEN 'Delivered' THEN 'delivered' ELSE 'failed' END AS status,
        assigned_at AS assigned,picked_up_at AS pickedUp,out_for_delivery_at AS outForDelivery,
        delivered_at AS delivered,failed_at AS failed,COALESCE(failure_reason,'') AS failReason";

    // the page uses short status words, the table uses the words of the ER diagram
    private const STATUS = ["pending" => "Assigned", "picked-up" => "Picked Up",
        "out-for-delivery" => "Out for Delivery", "delivered" => "Delivered", "failed" => "Failed Delivery"];

    public function __construct($conn, $partnerId)
    {
        $this->conn = $conn;
        $this->partnerId = $partnerId;
    }

    public function all()
    {
        $stmt = $this->conn->prepare("SELECT " . self::FIELDS . " FROM deliveries WHERE partner_id=? ORDER BY delivery_id DESC");
        $stmt->bind_param("i", $this->partnerId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function find($id)
    {
        $stmt = $this->conn->prepare("SELECT " . self::FIELDS . " FROM deliveries WHERE delivery_id=? AND partner_id=?");
        $stmt->bind_param("ii", $id, $this->partnerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function create($data)
    {
        $stmt = $this->conn->prepare("INSERT INTO deliveries (partner_id,customer_name,phone,address,instructions,cod)
            VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("issssd", $this->partnerId, $data["customer"], $data["phone"], $data["address"],
            $data["instructions"], $data["cod"]);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function update($id, $data)
    {
        $row = $this->find($id);
        if (!$row || $row["orderId"] !== null) {
            throw new DomainException("Order deliveries use the address and amount entered at checkout.");
        }
        $stmt = $this->conn->prepare("UPDATE deliveries SET customer_name=?,phone=?,address=?,instructions=?,cod=?
            WHERE delivery_id=? AND partner_id=? AND order_id IS NULL");
        $stmt->bind_param("ssssdii", $data["customer"], $data["phone"], $data["address"], $data["instructions"],
            $data["cod"], $id, $this->partnerId);
        $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM deliveries WHERE delivery_id=? AND partner_id=? AND order_id IS NULL");
        $stmt->bind_param("ii", $id, $this->partnerId);
        $stmt->execute();
        if ($stmt->affected_rows === 0 && $this->find($id)) {
            throw new DomainException("Marketplace deliveries stay linked to their order.");
        }
        return $stmt->affected_rows === 1;
    }

    public function changeStatus($id, $status, $reason)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("SELECT order_id,delivery_status,cod FROM deliveries WHERE delivery_id=? AND partner_id=? FOR UPDATE");
            $stmt->bind_param("ii", $id, $this->partnerId);
            $stmt->execute();
            $result = $stmt->get_result();
            $delivery = $result->fetch_assoc();
            if (!$delivery) {
                $this->conn->rollback();
                return false;
            }
            $old = array_search($delivery["delivery_status"], self::STATUS, true);
            $allowed = [
                "pending" => ["picked-up", "failed"], "picked-up" => ["out-for-delivery", "failed"],
                "out-for-delivery" => ["delivered", "failed"], "failed" => ["picked-up"], "delivered" => []
            ];
            if (!in_array($status, $allowed[$old], true)) {
                throw new DomainException("Choose the next available delivery status.");
            }
            $timeColumn = ["picked-up" => "picked_up_at", "out-for-delivery" => "out_for_delivery_at",
                           "delivered" => "delivered_at", "failed" => "failed_at"];
            // The timestamp column is selected from the fixed list above.
            $sql = "UPDATE deliveries SET delivery_status=?,failure_reason=?," . $timeColumn[$status] . "=NOW()
                WHERE delivery_id=? AND partner_id=?";
            $stmt = $this->conn->prepare($sql);
            $newStatus = self::STATUS[$status];
            $stmt->bind_param("ssii", $newStatus, $reason, $id, $this->partnerId);
            $stmt->execute();
            $orderId = $delivery["order_id"];
            if ($orderId) {
                $flow = new OrderWorkflow($this->conn);
                if ($status === "delivered") {
                    $stmt = $this->conn->prepare("UPDATE orders SET order_status='Delivered',
                        payment_status=IF(payment_status='Pending','Paid',payment_status)
                        WHERE order_id=? AND order_status='Shipped'");
                    $stmt->bind_param("i", $orderId);
                    $stmt->execute();
                    if ($stmt->affected_rows !== 1) {
                        throw new DomainException("Only a dispatched order can be delivered.");
                    }
                    $stmt = $this->conn->prepare("UPDATE payments SET payment_status='Paid' WHERE order_id=?");
                    $stmt->bind_param("i", $orderId);
                    $stmt->execute();
                }
                $stmt = $this->conn->prepare("SELECT c.user_id AS customer_user,s.user_id AS seller_user FROM orders o
                    LEFT JOIN customer_profiles c ON c.customer_id=o.customer_id
                    LEFT JOIN seller_profiles s ON s.seller_id=o.seller_id WHERE o.order_id=?");
                $stmt->bind_param("i", $orderId);
                $stmt->execute();
                $result = $stmt->get_result();
                $order = $result->fetch_assoc();
                $message = "Delivery for ORD-" . $orderId . " is " . str_replace("-", " ", $status) . ".";
                $flow->notify($order["customer_user"], $message);
                $flow->notify($order["seller_user"], $message);
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }
}
