<?php

class Cart
{
    private $conn;
    private $userId;
    private $customerId;
    private $cartId;

    public function __construct($conn, $userId)
    {
        $this->conn = $conn;
        $this->userId = $userId;
        $this->customerId = profileId($conn, "customer", $userId);
        // one cart per customer
        $stmt = $conn->prepare("INSERT IGNORE INTO carts (customer_id) VALUES (?)");
        $stmt->bind_param("i", $this->customerId);
        $stmt->execute();
        $stmt = $conn->prepare("SELECT cart_id FROM carts WHERE customer_id=?");
        $stmt->bind_param("i", $this->customerId);
        $stmt->execute();
        $this->cartId = (int) $stmt->get_result()->fetch_assoc()["cart_id"];
    }

    private function lockCustomer()
    {
        $stmt = $this->conn->prepare("SELECT name FROM users WHERE user_id=? FOR UPDATE");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        if (!$row) {
            throw new DomainException("Customer account unavailable.");
        }
        return $row["name"];
    }

    private function items($lock = false)
    {
        $sql = "SELECT p.product_id AS id,p.product_name AS name,s.seller_id AS sellerId,s.user_id AS sellerUserId,
                       s.store_name AS seller,p.stock,i.quantity,p.price,p.moderation_status AS status,p.archived,
                       (s.verification_status='Verified') AS storeVerified,
                       COALESCE(u.account_status,'Active') AS accountStatus,
                       COALESCE((SELECT MAX(m.discount_percent) FROM promotion_requests m WHERE m.seller_id=s.seller_id
                         AND m.approval_status='Approved' AND CURDATE() BETWEEN m.start_date AND m.end_date),0) AS promotion
                FROM cart_items i JOIN products p ON p.product_id=i.product_id
                JOIN seller_profiles s ON s.seller_id=p.seller_id
                LEFT JOIN users u ON u.user_id=s.user_id WHERE i.cart_id=? ORDER BY p.product_id";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->cartId);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }

    public function setQuantity($productId, $quantity, $add)
    {
        $this->conn->begin_transaction();
        try {
            $this->lockCustomer();
            $stmt = $this->conn->prepare("SELECT p.stock FROM products p JOIN seller_profiles s ON s.seller_id=p.seller_id
                LEFT JOIN users u ON u.user_id=s.user_id
                WHERE p.product_id=? AND p.moderation_status='Approved' AND p.archived=0
                      AND s.verification_status='Verified' AND COALESCE(u.account_status,'Active')='Active' FOR UPDATE");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();
            if (!$product) {
                throw new DomainException("This product is unavailable.");
            }
            if ($add) {
                $stmt = $this->conn->prepare("SELECT quantity FROM cart_items WHERE cart_id=? AND product_id=?");
                $stmt->bind_param("ii", $this->cartId, $productId);
                $stmt->execute();
                $result = $stmt->get_result();
                $item = $result->fetch_assoc();
                $quantity += (int) ($item["quantity"] ?? 0);
            }
            if ($quantity > (int) $product["stock"] || $quantity > 99) {
                throw new DomainException("This quantity is unavailable.");
            }
            $stmt = $this->conn->prepare("INSERT INTO cart_items (cart_id,product_id,quantity) VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)");
            $stmt->bind_param("iii", $this->cartId, $productId, $quantity);
            $stmt->execute();
            $this->conn->commit();
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }

    public function remove($productId)
    {
        $stmt = $this->conn->prepare("DELETE FROM cart_items WHERE cart_id=? AND product_id=?");
        $stmt->bind_param("ii", $this->cartId, $productId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    private function coupon($code, $lock = false)
    {
        $sql = "SELECT c.coupon_id,c.discount_type AS type,c.discount_value AS value FROM coupons c
            WHERE c.code=? AND c.expiry_date>=CURDATE()
            AND (c.student_only=0 OR EXISTS(SELECT 1 FROM customer_profiles v
                WHERE v.customer_id=? AND v.student_status='Verified'))";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $code, $this->customerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    private function savedCode()
    {
        $stmt = $this->conn->prepare("SELECT coupon_code FROM carts WHERE cart_id=?");
        $stmt->bind_param("i", $this->cartId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()["coupon_code"] ?? "";
    }

    public function setCoupon($code)
    {
        if ($code !== "" && !$this->coupon($code)) {
            throw new DomainException("The coupon is expired, unavailable or requires student verification.");
        }
        $stmt = $this->conn->prepare("UPDATE carts SET coupon_code=NULLIF(?,'') WHERE cart_id=?");
        $stmt->bind_param("si", $code, $this->cartId);
        $stmt->execute();
    }

    private function calculate($items, $coupon)
    {
        $subtotal = 0;
        $totalQuantity = 0;
        $groups = [];
        foreach ($items as $index => $item) {
            $unit = (int) round((float) $item["price"] * (100 - (float) $item["promotion"]));
            $cost = $unit * (int) $item["quantity"];
            $items[$index]["unitPrice"] = $unit / 100;
            $items[$index]["available"] = $item["status"] === "Approved" && !$item["archived"]
                && $item["storeVerified"] && $item["accountStatus"] === "Active"
                && $item["quantity"] <= $item["stock"];
            $seller = (int) $item["sellerId"];
            if (!isset($groups[$seller])) {
                $groups[$seller] = 0;
            }
            $groups[$seller] += $cost;
            $subtotal += $cost;
            $totalQuantity += (int) $item["quantity"];
        }
        $discount = 0;
        if ($coupon) {
            if ($coupon["type"] === "Percentage") {
                $discount = (int) round($subtotal * (float) $coupon["value"] / 100);
            } else {
                $discount = min($subtotal, (int) round((float) $coupon["value"] * 100));
            }
        }
        return ["items" => $items, "groups" => $groups, "subtotal" => $subtotal, "discount" => $discount,
            "quantity" => $totalQuantity];
    }

    public function summary()
    {
        $code = $this->savedCode();
        $coupon = $code === "" ? null : $this->coupon($code);
        $cart = $this->calculate($this->items(), $coupon);
        return ["items" => $cart["items"], "quantity" => $cart["quantity"], "coupon" => $code,
            "couponValid" => $code === "" || (bool) $coupon, "subtotal" => $cart["subtotal"] / 100,
            "discount" => $cart["discount"] / 100, "total" => ($cart["subtotal"] - $cart["discount"]) / 100];
    }

    public function checkout($data)
    {
        $this->conn->begin_transaction();
        try {
            $buyer = $this->lockCustomer();
            $items = $this->items(true);
            if (!$items) {
                throw new DomainException("Your cart is empty.");
            }
            $code = $this->savedCode();
            $coupon = $code === "" ? null : $this->coupon($code, true);
            if ($code !== "" && !$coupon) {
                throw new DomainException("Remove or replace your expired or ineligible coupon.");
            }
            $cart = $this->calculate($items, $coupon);
            foreach ($cart["items"] as $item) {
                if (!$item["available"]) {
                    throw new DomainException("Update the unavailable items in your cart before checkout.");
                }
            }
            $ids = [];
            $remainingDiscount = $cart["discount"];
            $remainingValue = $cart["subtotal"];
            foreach ($cart["groups"] as $sellerId => $sellerTotal) {
                if ($sellerTotal > 999999999999) {
                    throw new DomainException("This seller's order exceeds the supported amount. Reduce the quantities.");
                }
                $sellerDiscount = $remainingValue > 0 ? (int) round($remainingDiscount * $sellerTotal / $remainingValue) : 0;
                $remainingDiscount -= $sellerDiscount;
                $remainingValue -= $sellerTotal;
                $ids[] = $this->createOrder($buyer, $sellerId, $sellerTotal, $sellerDiscount, $cart["items"], $coupon, $data);
            }
            $stmt = $this->conn->prepare("DELETE FROM cart_items WHERE cart_id=?");
            $stmt->bind_param("i", $this->cartId);
            $stmt->execute();
            $this->setCoupon("");
            $this->conn->commit();
            return $ids;
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }

    private function createOrder($buyer, $sellerId, $sellerTotal, $sellerDiscount, $items, $coupon, $data)
    {
        $seller = "";
        $sellerUserId = null;
        foreach ($items as $item) {
            if ((int) $item["sellerId"] === $sellerId) {
                $seller = $item["seller"];
                $sellerUserId = $item["sellerUserId"];
                break;
            }
        }
        $amount = ($sellerTotal - $sellerDiscount) / 100;
        $discount = $sellerDiscount / 100;
        $couponId = $coupon["coupon_id"] ?? null;
        $stmt = $this->conn->prepare("INSERT INTO orders (customer_id,coupon_id,delivery_address,total_amount,
            seller_id,customer_name,seller_name,order_status) VALUES (?,?,?,?,?,?,?,'Pending')");
        $stmt->bind_param("iisdiss", $this->customerId, $couponId, $data["address"], $amount, $sellerId, $buyer, $seller);
        $stmt->execute();
        $id = $this->conn->insert_id;
        $stmt = $this->conn->prepare("INSERT INTO order_details
            (order_id,kind,recipient,phone,instructions,payment_method,discount) VALUES (?,'Checkout',?,?,?,?,?)");
        $stmt->bind_param("issssd", $id, $data["recipient"], $data["phone"], $data["instructions"], $data["paymentMethod"], $discount);
        $stmt->execute();
        // only the chosen method is stored, there is no payment gateway
        $methods = ["Cash on Delivery" => "Cash on Delivery", "bKash (demo)" => "bKash",
            "Nagad (demo)" => "Nagad", "Card (demo)" => "Credit or Debit Card"];
        $method = $methods[$data["paymentMethod"]];
        $stmt = $this->conn->prepare("INSERT INTO payments (order_id,method,amount) VALUES (?,?,?)");
        $stmt->bind_param("isd", $id, $method, $amount);
        $stmt->execute();
        foreach ($items as $item) {
            if ((int) $item["sellerId"] !== $sellerId) {
                continue;
            }
            $stmt = $this->conn->prepare("INSERT INTO order_items (order_id,product_id,item_name,sale_price,quantity) VALUES (?,?,?,?,?)");
            $stmt->bind_param("iisdi", $id, $item["id"], $item["name"], $item["unitPrice"], $item["quantity"]);
            $stmt->execute();
            $stmt = $this->conn->prepare("UPDATE products SET stock=stock-? WHERE product_id=? AND stock>=?");
            $stmt->bind_param("iii", $item["quantity"], $item["id"], $item["quantity"]);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new DomainException("Product stock changed. Refresh your cart and try again.");
            }
        }
        $flow = new OrderWorkflow($this->conn);
        $flow->notify($this->userId, "Order ORD-" . $id . " was placed.");
        $flow->notify($sellerUserId, "New order ORD-" . $id . " is ready for confirmation.");
        return $id;
    }
}
