<?php

require_once __DIR__ . "/../models/AccountProfile.php";

function profileApi($conn, $userId, $role, $method)
{
    $model = new AccountProfile($conn, $userId, $role);
    $profile = $model->find();
    if ($method === "PUT") {
        $data = readJson();
        $profile["name"] = formValue($data, "name", "Name", 100, 2);
        $profile["email"] = formEmail($data);
        $profile["phone"] = formPhone($data);
        if ($role === "customer" || $role === "seller" || $role === "admin") {
            $profile["address"] = formValue($data, "address", "Address", 255, 0);
        }
        if ($role === "seller") {
            $profile["storeName"] = formValue($data, "storeName", "Store name", 100);
            $profile["storeInfo"] = formValue($data, "storeInfo", "Store description", 500, 0);
        } elseif ($role === "admin") {
            $profile["birth"] = formDate($data, "birth", false);
            if ($profile["birth"] && $profile["birth"] > date("Y-m-d")) {
                jsonError(400, "Enter a past date of birth.");
            }
        } elseif ($role === "delivery") {
            $profile["vehicleType"] = formChoice($data, "vehicleType", "vehicle", ["Bicycle", "Motorbike", "Van"]);
            $profile["deliveryArea"] = formValue($data, "deliveryArea", "Delivery area", 100);
        }
        $model->update($profile);
        auditChange($role, $userId, "Profile updated");
    } elseif ($method !== "GET") {
        apiMethodNotAllowed("GET, PUT");
    }
    $profile["photo"] = $profile["photo"] ? $role . "/api/profile-photo.php" : "";
    jsonResponse(200, $profile);
}

function passwordApi($conn, $userId, $role, $method)
{
    if ($method !== "PUT") {
        apiMethodNotAllowed("PUT");
    }
    $data = readJson();
    $old = $data["currentPassword"] ?? "";
    $password = formPassword($data, "newPassword");
    if (!is_string($old) || $old === "" || strlen($old) > 72 || strpos($old, "\0") !== false) {
        jsonError(400, "Enter your current password.");
    }
    if ($password !== ($data["confirmPassword"] ?? "")) {
        jsonError(400, "Passwords do not match.");
    }
    if ($password === $old) {
        jsonError(400, "Choose a different password.");
    }
    $model = new AccountProfile($conn, $userId, $role);
    if (!$model->changePassword($old, $password)) {
        jsonError(400, "Current password is incorrect.");
    }
    refreshLogin($conn, $userId);
    auditChange($role, $userId, "Password updated");
    jsonResponse(204);
}

function removeUploadedProfilePhoto($folder, $file)
{
    if ($file && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $file) && is_file($folder . $file)) {
        unlink($folder . $file);
    }
}

function profilePhotoApi($conn, $userId, $role, $method)
{
    $model = new AccountProfile($conn, $userId, $role);
    $folder = __DIR__ . "/../../../storage/uploads/profiles/";
    if ($method === "GET") {
        $profile = $model->find();
        $file = $profile["photo"] ?? "";
        if (!preg_match('/^(?:admin\.png|[a-f0-9]{32}\.(?:jpg|png|webp))$/D', $file) || !is_readable($folder . $file)) {
            jsonError(404, "No profile photo was found.");
        }
        $mime = ["jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        header("Content-Type: " . $mime[pathinfo($file, PATHINFO_EXTENSION)]);
        readfile($folder . $file);
        exit;
    }
    if ($method === "DELETE") {
        $old = $model->changePhoto(null);
        removeUploadedProfilePhoto($folder, $old);
        auditChange($role, $userId, "Profile photo removed");
        jsonResponse(204);
    }
    if ($method !== "POST") {
        apiMethodNotAllowed("GET, POST, DELETE");
    }
    $file = $_FILES["photo"] ?? [];
    $error = $file["error"] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        jsonError(413, "Choose an image up to 2 MB.");
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
        jsonError(400, "Choose an image to upload.");
    }
    if ($file["size"] > 2 * 1024 * 1024) {
        jsonError(413, "Choose an image up to 2 MB.");
    }
    $info = new finfo(FILEINFO_MIME_TYPE);
    $extensions = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $type = $info->file($file["tmp_name"]);
    if (!isset($extensions[$type])) {
        jsonError(400, "Choose a JPEG, PNG or WebP image.");
    }
    $filename = bin2hex(random_bytes(16)) . "." . $extensions[$type];
    if (!move_uploaded_file($file["tmp_name"], $folder . $filename)) {
        jsonError(500, "Apache could not save the photo. Check the uploads folder permissions.");
    }
    try {
        $old = $model->changePhoto($filename);
    } catch (Throwable $exception) {
        removeUploadedProfilePhoto($folder, $filename);
        throw $exception;
    }
    removeUploadedProfilePhoto($folder, $old);
    auditChange($role, $userId, "Profile photo saved");
    jsonResponse(200, ["photo" => $role . "/api/profile-photo.php"]);
}
