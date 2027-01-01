<?php
// Shared by the Customer, Seller, Manager and Delivery controllers.
require_once(__DIR__ . "/session.php");   // session, CSRF token, currentUser()

// the name of each role in the roles table
const ROLE_NAMES = ["customer" => "Customer", "seller" => "Seller", "manager" => "Manager", "delivery" => "Delivery Partner"];

// Called before a role page is shown.
function startRolePage($role)
{
    if (currentUser(ROLE_NAMES[$role]) === null) {
        header("Location: ../../common/auth/controllers/AuthController.php");
        exit;
    }
    // these pages use onclick="..." and style="...", so inline code is allowed here
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    header("Cache-Control: no-store");
    define("NOVACART_PAGE", true);
}

// customer_id, seller_id or partner_id of this user
function profileId($conn, $role, $userId)
{
    $tables = ["customer" => ["customer_profiles", "customer_id"], "seller" => ["seller_profiles", "seller_id"],
        "delivery" => ["delivery_partner_profiles", "partner_id"]];
    [$table, $column] = $tables[$role];
    if ($role !== "seller") {   // a store needs details, the other two profiles can be empty
        $stmt = $conn->prepare("INSERT IGNORE INTO $table (user_id) VALUES (?)");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }
    $stmt = $conn->prepare("SELECT $column AS id FROM $table WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return (int) ($stmt->get_result()->fetch_assoc()["id"] ?? 0);
}

function startRoleApi($role)
{
    set_exception_handler("roleApiError");
    if (empty($_SESSION["user_id"])) {
        jsonError(401, "Please log in.");
    }
    $user = currentUser(ROLE_NAMES[$role]);   // also checks the account is still active
    if ($user === null) {
        jsonError(403, "This page is only for the " . ROLE_NAMES[$role] . " role.");
    }

    $method = $_SERVER["REQUEST_METHOD"];
    if ($method !== "GET" && !validToken()) {
        jsonError(403, "The form expired. Reload the page and try again.");
    }

    $userId = (int) $user["user_id"];
    $db = new DBConn();
    $conn = $db->connect();
    session_write_close();
    return [$conn, $userId, $method];
}

// after a password change this session stays logged in (other sessions are logged out)
function refreshLogin($conn, $userId)
{
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $hash = $stmt->get_result()->fetch_assoc()["password_hash"];
    session_start();
    $_SESSION["fingerprint"] = hash("sha256", $hash);
    session_write_close();
}

function csrfToken()
{
    return $_SESSION["csrf"];
}

function jsonResponse($status, $data = null)
{
    http_response_code($status);
    if ($status !== 204) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    exit;
}

function jsonError($status, $message)
{
    jsonResponse($status, ["error" => $message]);
}

function apiMethodNotAllowed($allowed)
{
    header("Allow: " . $allowed);
    jsonError(405, "Method not allowed.");
}

function readJson()
{
    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        jsonError(400, "Send the form data as JSON.");
    }
    return $data;
}

function roleApiError($exception)
{
    if ($exception instanceof DomainException) {
        jsonError(409, $exception->getMessage());
    }
    if ($exception instanceof mysqli_sql_exception) {
        if ($exception->getCode() === 1062) {
            jsonError(409, "A record with this value already exists.");
        }
        if (in_array($exception->getCode(), [1451, 1452], true)) {
            jsonError(409, "This record is linked to other data or is no longer available.");
        }
    }
    error_log($exception->getMessage());
    jsonError(500, "The request could not be completed.");
}

function apiId($value = null)
{
    $id = filter_var($value ?? ($_GET["id"] ?? ""), FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 4294967295]]);
    if ($id === false) {
        jsonError(400, "A valid record ID is required.");
    }
    return $id;
}

function formValue($data, $field, $label, $max, $min = 1)
{
    $value = $data[$field] ?? "";
    if (!is_string($value)) {
        jsonError(400, "$label must be text.");
    }
    $value = trim($value);
    $length = preg_match_all("/./us", $value);
    if ($length === false || $length < $min || $length > $max) {
        jsonError(400, "$label must contain $min to $max characters.");
    }
    return $value;
}

function formChoice($data, $field, $label, $choices)
{
    $value = $data[$field] ?? "";
    if (!in_array($value, $choices, true)) {
        jsonError(400, "Choose a valid " . $label . ".");
    }
    return $value;
}

function formNumber($data, $field, $label, $min, $max)
{
    $value = $data[$field] ?? "";
    if (!is_numeric($value) || !is_finite((float) $value) || $value < $min || $value > $max) {
        jsonError(400, "$label must be between $min and $max.");
    }
    return round((float) $value, 2);
}

function formInteger($data, $field, $label, $min, $max)
{
    $value = filter_var($data[$field] ?? "", FILTER_VALIDATE_INT,
        ["options" => ["min_range" => $min, "max_range" => $max]]);
    if ($value === false) {
        jsonError(400, "$label must be a whole number from $min to $max.");
    }
    return $value;
}

function formDate($data, $field, $required = true)
{
    $value = $data[$field] ?? "";
    if (!$required && ($value === "" || $value === null)) {
        return null;
    }
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) ||
        (int) $parts[1] < 1000 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        jsonError(400, "Enter a valid date.");
    }
    return $value;
}

function formPhone($data, $field = "phone", $required = true)
{
    $value = formValue($data, $field, "Mobile number", 24, $required ? 1 : 0);
    if (!$required && $value === "") {
        return "";
    }
    $value = preg_replace('/\s+/', '', $value);
    if (!preg_match('/^(?:\+880|0)(1\d{9})$/D', $value, $matches)) {
        jsonError(400, "Enter a valid Bangladesh mobile number.");
    }
    return "+880" . $matches[1];
}

function formEmail($data)
{
    $email = strtolower(formValue($data, "email", "Email", 254));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError(400, "Enter a valid email.");
    }
    return $email;
}

function formPassword($data, $key = "password")
{
    $password = $data[$key] ?? "";
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 ||
        strpos($password, "\0") !== false || !preg_match('/[0-9]/', $password)) {
        jsonError(400, "Use 8 to 72 bytes for the password and include a number.");
    }
    return $password;
}

function rowsFromStatement($stmt)
{
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function auditChange($role, $userId, $action, $id = null)
{
    $message = date("Y-m-d H:i:s") . " | " . ucfirst($role) . " " . $userId . " | " . $action;
    if ($id !== null) {
        $message .= " #" . $id;
    }
    if (file_put_contents(__DIR__ . "/../storage/logs/activity.log", $message . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        error_log("NovaCart could not write its activity log.");
    }
}

function roleCrud($model, $method, $data, $label, $role, $userId)
{
    switch ($method) {
        case "GET":
            if (!isset($_GET["id"])) {
                jsonResponse(200, $model->all());
            }
            $row = $model->find(apiId());
            if (!$row) {
                jsonError(404, "$label not found.");
            }
            jsonResponse(200, $row);

        case "POST":
            $id = $model->create($data);
            auditChange($role, $userId, "$label created", $id);
            jsonResponse(201, ["id" => $id]);

        case "PUT":
            $id = apiId();
            if (!$model->find($id)) {
                jsonError(404, "$label not found.");
            }
            $model->update($id, $data);
            auditChange($role, $userId, "$label updated", $id);
            jsonResponse(200, ["id" => $id]);

        case "DELETE":
            $id = apiId();
            if (!$model->delete($id)) {
                jsonError(404, "$label not found.");
            }
            auditChange($role, $userId, "$label deleted", $id);
            jsonResponse(204);

        default:
            apiMethodNotAllowed("GET, POST, PUT, DELETE");
    }
}
