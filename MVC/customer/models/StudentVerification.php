<?php

class StudentVerification
{
    private $conn;
    private $customerId;

    public function __construct($conn, $customerId)
    {
        $this->conn = $conn;
        $this->customerId = $customerId;
    }

    public function find()
    {
        $stmt = $this->conn->prepare("SELECT customer_id AS id,student_name AS name,university,student_id AS studentId,
            student_status AS status FROM customer_profiles WHERE customer_id=? AND student_status<>'Not Student'");
        $stmt->bind_param("i", $this->customerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function save($data)
    {
        $stmt = $this->conn->prepare("UPDATE customer_profiles SET student_name=?,university=?,student_id=?,
            student_status='Pending' WHERE customer_id=?");
        $stmt->bind_param("sssi", $data["name"], $data["university"], $data["studentId"], $this->customerId);
        $stmt->execute();
    }

    public function delete()
    {
        $stmt = $this->conn->prepare("UPDATE customer_profiles SET student_name=NULL,university=NULL,student_id=NULL,
            student_status='Not Student' WHERE customer_id=?");
        $stmt->bind_param("i", $this->customerId);
        $stmt->execute();
    }

    public function offers()
    {
        $stmt = $this->conn->prepare("SELECT coupon_id AS id,code,discount_type AS type,discount_value AS value,expiry_date AS expiry,
            student_only AS studentOnly,IF(expiry_date<CURDATE(),'Expired','Active') AS status FROM coupons ORDER BY coupon_id DESC");
        $stmt->execute();
        return rowsFromStatement($stmt);
    }
}
