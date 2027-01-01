<?php

require_once __DIR__ . "/../../common/api.php";
require_once __DIR__ . "/../../common/auth/controllers/profile-api.php";
require_once __DIR__ . "/../../common/models/OrderWorkflow.php";
require_once __DIR__ . "/../../common/notifications-api.php";
require_once __DIR__ . "/../models/Cart.php";
require_once __DIR__ . "/../models/Catalogue.php";
require_once __DIR__ . "/../models/CustomerOrder.php";
require_once __DIR__ . "/../models/CustomerProfileRecord.php";
require_once __DIR__ . "/../models/ShoppingNote.php";
require_once __DIR__ . "/../models/StudentVerification.php";

function showCustomerPage()
{
    startRolePage("customer");
    require __DIR__ . "/../views/index.php";
}

function customerApi($action)
{
    [$conn, $userId, $method] = startRoleApi("customer");
    $controller = new CustomerController($conn, $userId);
    switch ($action) {
        case "profile-records":
            $controller->profileRecords($method);
            break;
        case "shopping-notes":
            $controller->shoppingNotes($method);
            break;
        case "catalogue":
            $controller->catalogue($method);
            break;
        case "cart":
            $controller->cart($method);
            break;
        case "checkout":
            $controller->checkout($method);
            break;
        case "orders":
            $controller->orders($method);
            break;
        case "student":
            $controller->student($method);
            break;
        case "offers":
            $controller->offers($method);
            break;
        case "notifications":
            $controller->notifications($method);
            break;
        case "profile":
            profileApi($conn, $userId, "customer", $method);
            break;
        case "profile-photo":
            profilePhotoApi($conn, $userId, "customer", $method);
            break;
        case "password":
            passwordApi($conn, $userId, "customer", $method);
            break;
        default:
            jsonError(404, "API not found.");
    }
}

class CustomerController
{
    private $conn;
    private $userId;

    public function __construct($conn, $userId)
    {
        $this->conn = $conn;
        $this->userId = $userId;
    }

    public function profileRecords($method)
    {
        $model = new CustomerProfileRecord($this->conn, $this->userId);
        $data = [];
        if ($method === "POST" || $method === "PUT") {
            $input = readJson();
            $data = ["label" => formValue($input,"label","Label",80),
                "name" => formValue($input,"name","Recipient name",100), "phone" => formPhone($input),
                "address" => formValue($input,"address","Address",255,5)];
        }
        roleCrud($model, $method, $data, "Delivery profile", "customer", $this->userId);
    }

    public function shoppingNotes($method)
    {
        $model = new ShoppingNote($this->conn, $this->userId);
        $data = [];
        if ($method === "POST" || $method === "PUT") {
            $input = readJson();
            $data = ["note" => formValue($input,"note","Note",300)];
        }
        roleCrud($model, $method, $data, "Shopping note", "customer", $this->userId);
    }


    public function catalogue($method)
    {
        if ($method !== "GET") apiMethodNotAllowed("GET");
        $model = new Catalogue($this->conn);
        jsonResponse(200, $model->all());
    }

    public function cart($method)
    {
        $model = new Cart($this->conn, $this->userId);
        if ($method === "POST" || $method === "PUT") {
            $data = readJson();
            $quantity = formInteger($data,"quantity","Quantity",1,99);
            $model->setQuantity(apiId($data["productId"] ?? ""), $quantity, $method === "POST");
        } elseif ($method === "PATCH") {
            $data = readJson();
            $model->setCoupon(strtoupper(formValue($data,"code","Coupon code",32,0)));
        } elseif ($method === "DELETE") {
            if (!$model->remove(apiId())) jsonError(404, "Cart item not found.");
        } elseif ($method !== "GET") {
            apiMethodNotAllowed("GET, POST, PUT, PATCH, DELETE");
        }
        jsonResponse(200, $model->summary());
    }

    public function checkout($method)
    {
        if ($method !== "POST") apiMethodNotAllowed("POST");
        $input = readJson();
        $data = ["recipient" => formValue($input,"recipient","Recipient name",100,0),
            "address" => formValue($input,"address","Delivery address",255,5), "phone" => formPhone($input),
            "instructions" => formValue($input,"instructions","Delivery instructions",300,0),
            "paymentMethod" => formChoice($input,"paymentMethod","payment method",["Cash on Delivery","bKash (demo)","Nagad (demo)","Card (demo)"])];
        $model = new Cart($this->conn, $this->userId);
        $ids = $model->checkout($data);
        foreach ($ids as $id) {
            auditChange("customer", $this->userId, "Order placed", $id);
        }
        jsonResponse(201, ["ids" => $ids]);
    }

    public function orders($method)
    {
        $model = new CustomerOrder($this->conn, profileId($this->conn, "customer", $this->userId));
        if ($method === "GET") {
            if (!isset($_GET["id"])) jsonResponse(200, $model->all());
            $row = $model->find(apiId());
            if (!$row) jsonError(404, "Order not found.");
            jsonResponse(200, $row);
        }
        $id = apiId();
        if ($method === "PUT") {
            $address = formValue(readJson(),"address","Delivery address",255,5);
            if (!$model->updateAddress($id, $address)) jsonError(404, "Order not found.");
            auditChange("customer", $this->userId, "Order address updated", $id);
            jsonResponse(200, ["id" => $id]);
        }
        if ($method === "DELETE") {
            $flow = new OrderWorkflow($this->conn);
            if (!$flow->changeStatus($id, "Cancelled", "customer", $this->userId)) jsonError(404, "Order not found.");
            auditChange("customer", $this->userId, "Order cancelled", $id);
            jsonResponse(204);
        }
        apiMethodNotAllowed("GET, PUT, DELETE");
    }

    public function student($method)
    {
        $model = new StudentVerification($this->conn, profileId($this->conn, "customer", $this->userId));
        if ($method === "POST" || $method === "PUT") {
            $input = readJson();
            $model->save(["name" => formValue($input,"name","Student name",100,2),
                "university" => formValue($input,"university","University",100,2),
                "studentId" => formValue($input,"studentId","Student ID",40,4)]);
            auditChange("customer", $this->userId, "Student application submitted");
            jsonResponse($method === "POST" ? 201 : 200, $model->find());
        }
        if ($method === "DELETE") {
            $model->delete();
            auditChange("customer", $this->userId, "Student application removed");
            jsonResponse(204);
        }
        if ($method !== "GET") apiMethodNotAllowed("GET, POST, PUT, DELETE");
        jsonResponse(200, $model->find());
    }

    public function offers($method)
    {
        if ($method !== "GET") apiMethodNotAllowed("GET");
        $model = new StudentVerification($this->conn, profileId($this->conn, "customer", $this->userId));
        jsonResponse(200, $model->offers());
    }

    public function notifications($method)
    {
        userNotificationApi($this->conn, $this->userId, $method);
    }
}

// opening this file in the browser shows the page; the api files only include it
if (realpath($_SERVER["SCRIPT_FILENAME"]) === __FILE__) {
    showCustomerPage();
}
