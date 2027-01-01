<?php

class CustomerOrder
{
    private $conn;
    private $userId;
    private const FIELDS = "o.order_id AS id,DATE(o.order_date) AS date,o.seller_name AS seller,o.total_amount AS amount,
        o.order_status AS status,o.payment_status AS paymentStatus,d.kind,o.delivery_address AS address,d.phone,
        d.payment_method AS payment,d.instructions,
        CASE v.delivery_status WHEN 'Assigned' THEN 'pending' WHEN 'Picked Up' THEN 'picked-up'
            WHEN 'Out for Delivery' THEN 'out-for-delivery' WHEN 'Delivered' THEN 'delivered'
            WHEN 'Failed Delivery' THEN 'failed' END AS deliveryStatus,
        (SELECT GROUP_CONCAT(CONCAT(i.item_name,' × ',i.quantity) ORDER BY i.order_item_id SEPARATOR ', ')
         FROM order_items i WHERE i.order_id=o.order_id) AS items";

    public function __construct($conn, $userId)
    {
        $this->conn = $conn;
        $this->userId = $userId;
    }

    public function all()
    {
        $stmt = $this->conn->prepare("SELECT " . self::FIELDS . " FROM orders o LEFT JOIN order_details d ON d.order_id=o.order_id
            LEFT JOIN deliveries v ON v.order_id=o.order_id WHERE o.customer_id=? ORDER BY o.order_id DESC");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function find($id)
    {
        $stmt = $this->conn->prepare("SELECT " . self::FIELDS . " FROM orders o LEFT JOIN order_details d ON d.order_id=o.order_id
            LEFT JOIN deliveries v ON v.order_id=o.order_id WHERE o.order_id=? AND o.customer_id=?");
        $stmt->bind_param("ii", $id, $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function updateAddress($id, $address)
    {
        $stmt = $this->conn->prepare("UPDATE orders o JOIN order_details d ON d.order_id=o.order_id SET o.delivery_address=?
            WHERE o.order_id=? AND o.customer_id=? AND d.kind='Checkout' AND o.order_status IN ('Pending','Processing')");
        $stmt->bind_param("sii", $address, $id, $this->userId);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            $order = $this->find($id);
            if (!$order) {
                return false;
            }
            if ($order["kind"] !== "Checkout" || !in_array($order["status"], ["Pending", "Processing"], true)) {
                throw new DomainException("Only pending or processing orders allow address edits.");
            }
        }
        return true;
    }
}
