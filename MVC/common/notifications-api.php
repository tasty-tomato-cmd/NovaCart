<?php

require_once __DIR__ . "/models/UserNotifications.php";

function userNotificationApi($conn, $userId, $method)
{
    $model = new UserNotifications($conn, $userId);
    if ($method === "GET") {
        jsonResponse(200, $model->all());
    }
    if ($method === "PATCH" && !isset($_GET["id"])) {
        $model->markAll();
        jsonResponse(204);
    }
    if ($method === "PUT" || $method === "DELETE") {
        $status = "Deleted";
        if ($method === "PUT") {
            $status = formChoice(readJson(), "status", "status", ["Read", "Unread"]);
        }
        if (!$model->setStatus(apiId(), $status)) {
            jsonError(404, "Notification not found.");
        }
        jsonResponse(204);
    }
    apiMethodNotAllowed("GET, PUT, PATCH, DELETE");
}
