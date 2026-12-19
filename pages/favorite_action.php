<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/favorites_helper.php";

ensureSessionStarted();

$returnTo = resolveSafePagesReturnTarget(
    $_POST["return_to"] ?? $_GET["return_to"] ?? "favorites.php",
    "favorites.php"
);

if (!isset($_SESSION["user_id"])) {
    $loginRedirect = "../pages/" . $returnTo;
    header("Location: ../auth/login.php?redirect=" . urlencode($loginRedirect));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
    http_response_code(403);
    exit("Invalid security token. Please refresh the page and try again.");
}

$itemType = trim((string) ($_POST["item_type"] ?? ""));
$action = trim((string) ($_POST["action"] ?? ""));
$itemId = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);

if ($itemId === false || $itemId === null) {
    $_SESSION["favorite_flash"] = [
        "type" => "warning",
        "message" => "Invalid item selected.",
    ];
    header("Location: " . $returnTo);
    exit;
}

try {
    $result = updateUserFavorite(
        $conn,
        (int) $_SESSION["user_id"],
        $itemType,
        (int) $itemId,
        $action
    );

    $_SESSION["favorite_flash"] = [
        "type" => $result["ok"] ? "success" : "warning",
        "message" => $result["message"],
    ];
} catch (PDOException $e) {
    $_SESSION["favorite_flash"] = [
        "type" => "danger",
        "message" => "Unable to update favorites right now. Please try again.",
    ];
}

header("Location: " . $returnTo);
exit;
