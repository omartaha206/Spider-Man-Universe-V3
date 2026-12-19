<?php

require_once __DIR__ . "/config/favorites_helper.php";

ensureSessionStarted();

$rawReturn = (string) ($_POST["return_to"] ?? "/index.php");
$safeReturn = "/index.php";

if (
    $rawReturn !== "" &&
    !preg_match('/[\r\n\\\\]/', $rawReturn) &&
    str_starts_with($rawReturn, "/") &&
    !str_starts_with($rawReturn, "//")
) {
    $safeReturn = $rawReturn;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . $safeReturn);
    exit;
}

if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
    http_response_code(403);
    exit("Invalid security token. Please refresh the page and try again.");
}

$requestedMode = strtolower(trim((string) ($_POST["mode"] ?? "")));
$currentMode = (($_SESSION["color_mode"] ?? "dark") === "light") ? "light" : "dark";

if ($requestedMode === "light" || $requestedMode === "dark") {
    $_SESSION["color_mode"] = $requestedMode;
} else {
    $_SESSION["color_mode"] = ($currentMode === "dark") ? "light" : "dark";
}

header("Location: " . $safeReturn);
exit;
