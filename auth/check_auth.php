<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    $scriptDir = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/"));
    $loginPath = str_starts_with($scriptDir, "/auth") ? "login.php" : "../auth/login.php";
    if ($scriptDir === "/" || $scriptDir === "") {
        $loginPath = "auth/login.php";
    }

    $requestUri = (string) ($_SERVER["REQUEST_URI"] ?? "");
    $redirectQuery = ($requestUri !== "" && str_starts_with($requestUri, "/") && !str_starts_with($requestUri, "//"))
        ? "?redirect=" . urlencode($requestUri)
        : "";

    header("Location: " . $loginPath . $redirectQuery);
    exit;
}
