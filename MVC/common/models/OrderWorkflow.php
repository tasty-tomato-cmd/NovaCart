<?php

class OrderWorkflow
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function notify($recipient, $message)
    {
        if (!$recipient) {
            return;
        }
        $stmt = $this->conn->prepare("INSERT INTO notifications (user_id,message) VALUES (?,?)");
        $stmt->bind_param("is", $recipient, $message);
        $stmt->execute();
    }

    public function partners()
    {
        $stmt = $this->conn->prepare("SELECT d.partner_id AS id,u.name,d.delivery_area AS area
            FROM delivery_partner_profiles d JOIN users u ON u.user_id=d.user_id
            WHERE u.account_status='Active' ORDER BY u.name");
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    // All roles use this transaction when changing a linked order's status.
    public function changeStatus($id, $status, $role, $userId, $partnerId = null)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("SELECT o.order_id AS id,o.order_status,o.payment_status,o.total_amount AS amount,
                o.customer_name,o.delivery_address AS address,c.user_id AS customer_user,s.user_id AS seller_user,
                d.kind,d.recipient,d.phone,d.instructions,d.payment_method
                FROM orders o LEFT JOIN order_details d ON d.order_id=o.order_id
                LEFT JOIN customer_profiles c ON c.customer_id=o.customer_id
                LEFT JOIN seller_profiles s ON s.seller_id=o.seller_id WHERE o.order_id=? FOR UPDATE");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $order = $result->fetch_assoc();
            if (!$order || ($role === "customer" && (int) $order["customer_user"] !== $userId) ||
                ($role === "seller" && (int) $order["seller_user"] !== $userId)) {
                $this->conn->rollback();
                return false;
            }
            $old = $order["order_status"];
            if ($order["kind"] === "Checkout") {
                $this->updateCheckout($order, $status, $role, $partnerId);
            } elseif ($role === "customer") {
                throw new DomainException("This order cannot be cancelled here.");
            } elseif ($role === "seller" && $old === "Delivered" && $status !== "Delivered") {
                throw new DomainException("Completed orders cannot be reopened.");
            }

            $stmt = $this->conn->prepare("UPDATE orders SET order_status=? WHERE order_id=?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            if ($old !== $status) {
                $this->notify($order["customer_user"], "Order ORD-" . $id . " is " . strtolower($status) . ".");
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }

    private function updateCheckout($order, $status, $role, $partnerId)
    {
        $id = (int) $order["id"];
        $old = $order["order_status"];
        if ($status === $old) {
            return;
        }
        if ($status === "Cancelled" && in_array($old, ["Pending", "Processing"], true)) {
            if ($order["payment_status"] !== "Pending") {
                throw new DomainException("Paid orders require settlement before cancellation.");
            }
            $stmt = $this->conn->prepare("UPDATE products p JOIN order_items i ON i.product_id=p.product_id
                SET p.stock=p.stock+i.quantity WHERE i.order_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            return;
        }
        if ($role === "customer") {
            throw new DomainException("Only pending or processing orders can be cancelled.");
        }
        if ($old === "Pending" && $status === "Processing") {
            return;
        }
        if ($old === "Processing" && $status === "Shipped" && $role === "seller" && $partnerId) {
            $stmt = $this->conn->prepare("SELECT d.user_id FROM delivery_partner_profiles d JOIN users u ON u.user_id=d.user_id
                WHERE d.partner_id=? AND u.account_status='Active' FOR UPDATE");
            $stmt->bind_param("i", $partnerId);
            $stmt->execute();
            $partner = $stmt->get_result()->fetch_assoc();
            if (!$partner) {
                throw new DomainException("Choose an active delivery partner.");
            }
            $cod = $order["payment_method"] === "Cash on Delivery" ? $order["amount"] : 0;
            $recipient = $order["recipient"] ?: $order["customer_name"];
            $stmt = $this->conn->prepare("INSERT INTO deliveries
                (order_id,partner_id,customer_name,phone,address,instructions,cod) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param("iissssd", $id, $partnerId, $recipient, $order["phone"],
                $order["address"], $order["instructions"], $cod);
            $stmt->execute();
            $this->notify($partner["user_id"], "Delivery assigned for ORD-" . $id . ".");
            return;
        }
        throw new DomainException("Confirm the order first, then dispatch it from the seller portal. Its assigned partner completes delivery.");
    }
}
