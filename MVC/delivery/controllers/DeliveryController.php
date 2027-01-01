<?php

require_once __DIR__ . "/../../common/api.php";
require_once __DIR__ . "/../../common/auth/controllers/profile-api.php";
require_once __DIR__ . "/../../common/models/OrderWorkflow.php";
require_once __DIR__ . "/../../common/notifications-api.php";
require_once __DIR__ . "/../models/Delivery.php";
require_once __DIR__ . "/../models/DeliveryIssue.php";

function showDeliveryPage()
{
    startRolePage("delivery");
    require __DIR__ . "/../views/index.php";
}

function deliveryApi($action)
{
    [$conn, $userId, $method] = startRoleApi("delivery");
    $controller = new DeliveryController($conn, $userId);
    switch ($action) {
        case "deliveries":
            $controller->deliveries($method);
            break;
        case "issues":
            $controller->issues($method);
            break;
        case "overview":
            $controller->overview($method);
            break;
        case "notifications":
            $controller->notifications($method);
            break;
        case "profile":
            profileApi($conn, $userId, "delivery", $method);
            break;
        case "profile-photo":
            profilePhotoApi($conn, $userId, "delivery", $method);
            break;
        case "password":
            passwordApi($conn, $userId, "delivery", $method);
            break;
        default:
            jsonError(404, "API not found.");
    }
}

class DeliveryController
{
    private $conn;
    private $userId;

    public function __construct($conn, $userId)
    {
        $this->conn = $conn;
        $this->userId = $userId;
    }

    public function deliveries($method)
    {
        $model = new Delivery($this->conn, profileId($this->conn, "delivery", $this->userId));
        if ($method === "PATCH") {
            $id = apiId();
            $input = readJson();
            $status = formChoice($input,"status","delivery status",["picked-up","out-for-delivery","delivered","failed"]);
            $reason = "";
            if ($status === "failed") {
                $reason = formValue($input,"reason","Failure reason",160,3);
            }
            if (!$model->changeStatus($id, $status, $reason)) {
                jsonError(404, "Delivery not found.");
            }
            auditChange("delivery", $this->userId, "Delivery status updated", $id);
            jsonResponse(200, ["id" => $id]);
        }
        $data = [];
        if ($method === "POST" || $method === "PUT") {
            $input = readJson();
            $data = ["customer" => formValue($input,"customer","Customer",100),
                "phone" => formPhone($input), "address" => formValue($input,"address","Address",255,5),
                "instructions" => formValue($input,"instructions","Instructions",300,0),
                "cod" => formNumber($input,"cod","Amount",0,9999999999.99)];
        }
        roleCrud($model, $method, $data, "Delivery", "delivery", $this->userId);
    }

    public function issues($method)
    {
        $model = new DeliveryIssue($this->conn, profileId($this->conn, "delivery", $this->userId));
        $data = [];
        if ($method === "POST" || $method === "PUT") {
            $input = readJson();
            $data = ["deliveryId" => apiId($input["deliveryId"] ?? ""),
                "type" => formChoice($input,"type","issue type",["Customer unavailable","Wrong or incomplete address",
                    "Customer unreachable by phone","Package damaged","Other"]),
                "description" => formValue($input,"description","Description",300,10)];
        }
        roleCrud($model, $method, $data, "Delivery issue", "delivery", $this->userId);
    }


    public function overview($method)
    {
        if ($method !== "GET") apiMethodNotAllowed("GET");
        $deliveries = new Delivery($this->conn, profileId($this->conn, "delivery", $this->userId));
        $issues = new DeliveryIssue($this->conn, profileId($this->conn, "delivery", $this->userId));
        $profile = new AccountProfile($this->conn, $this->userId, "delivery");
        $account = $profile->find();
        jsonResponse(200, ["name" => $account["name"], "deliveries" => $deliveries->all(), "issues" => $issues->all()]);
    }

    public function notifications($method)
    {
        userNotificationApi($this->conn, $this->userId, $method);
    }
}

// opening this file in the browser shows the page; the api files only include it
if (realpath($_SERVER["SCRIPT_FILENAME"]) === __FILE__) {
    showDeliveryPage();
}
