<?php

class AccountProfile
{
    private $conn;
    private $userId;
    private $role;

    public function __construct($conn, $userId, $role)
    {
        $this->conn = $conn;
        $this->userId = $userId;
        $this->role = $role;
    }

    public function find()
    {
        $sql = "SELECT u.name,u.email,u.phone,COALESCE(c.address,s.store_address,u.address) AS address,u.department,
                       u.profile_picture AS photo,s.store_name AS storeName,s.store_description AS storeInfo,
                       (s.verification_status='Verified') AS storeVerified,d.vehicle_type AS vehicleType,
                       d.delivery_area AS deliveryArea,u.joined_date AS joined,u.date_of_birth AS birth
                FROM users u LEFT JOIN customer_profiles c ON c.user_id=u.user_id
                LEFT JOIN seller_profiles s ON s.user_id=u.user_id
                LEFT JOIN delivery_partner_profiles d ON d.user_id=u.user_id WHERE u.user_id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function update($data)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("UPDATE users SET name=?,email=?,phone=?,address=? WHERE user_id=?");
            $stmt->bind_param("ssssi", $data["name"], $data["email"], $data["phone"], $data["address"], $this->userId);
            $stmt->execute();
            if ($this->role === "customer") {
                $stmt = $this->conn->prepare("UPDATE customer_profiles SET address=? WHERE user_id=?");
                $stmt->bind_param("si", $data["address"], $this->userId);
                $stmt->execute();
            } elseif ($this->role === "seller") {
                $stmt = $this->conn->prepare("UPDATE seller_profiles SET store_name=?,store_description=?,store_address=? WHERE user_id=?");
                $stmt->bind_param("sssi", $data["storeName"], $data["storeInfo"], $data["address"], $this->userId);
                $stmt->execute();
            } elseif ($this->role === "delivery") {
                $stmt = $this->conn->prepare("UPDATE delivery_partner_profiles SET vehicle_type=?,delivery_area=? WHERE user_id=?");
                $stmt->bind_param("ssi", $data["vehicleType"], $data["deliveryArea"], $this->userId);
                $stmt->execute();
            }
            $this->conn->commit();
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }

    public function changePassword($current, $password)
    {
        $stmt = $this->conn->prepare("SELECT password_hash FROM users WHERE user_id=?");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        if (!$user || !password_verify($current, $user["password_hash"])) {
            return false;
        }
        $oldHash = $user["password_hash"];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare("UPDATE users SET password_hash=? WHERE user_id=? AND password_hash=?");
        $stmt->bind_param("sis", $hash, $this->userId, $oldHash);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    public function changePhoto($photo)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("SELECT profile_picture AS photo FROM users WHERE user_id=? FOR UPDATE");
            $stmt->bind_param("i", $this->userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            if (!$user) {
                throw new DomainException("The account is unavailable.");
            }
            $stmt = $this->conn->prepare("UPDATE users SET profile_picture=? WHERE user_id=?");
            $stmt->bind_param("si", $photo, $this->userId);
            $stmt->execute();
            $this->conn->commit();
            return $user["photo"];
        } catch (Throwable $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }
}
