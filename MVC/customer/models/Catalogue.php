<?php

class Catalogue
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function all()
    {
        $sql = "SELECT p.product_id AS id,p.product_name AS name,p.description,c.category_name AS category,
                       s.store_name AS seller,p.stock,p.price,
                       COALESCE((SELECT MAX(m.discount_percent) FROM promotion_requests m WHERE m.seller_id=s.seller_id
                         AND m.approval_status='Approved' AND CURDATE() BETWEEN m.start_date AND m.end_date),0) AS promotion
                FROM products p JOIN categories c ON c.category_id=p.category_id
                JOIN seller_profiles s ON s.seller_id=p.seller_id LEFT JOIN users u ON u.user_id=s.user_id
                WHERE p.moderation_status='Approved' AND p.archived=0 AND s.verification_status='Verified'
                    AND COALESCE(u.account_status,'Active')='Active' ORDER BY p.product_id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return rowsFromStatement($stmt);
    }
}
