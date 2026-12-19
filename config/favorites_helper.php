<?php

/**
 * Ensure a PHP session is active before reading or writing session state.
 */
function ensureSessionStarted(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Get or generate the per-session CSRF token.
 */
function getCsrfToken(): string
{
    ensureSessionStarted();

    if (empty($_SESSION["csrf_token"]) || !is_string($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

/**
 * Validate a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $submittedToken): bool
{
    ensureSessionStarted();

    $sessionToken = $_SESSION["csrf_token"] ?? "";
    if (!is_string($sessionToken) || $sessionToken === "" || !is_string($submittedToken) || $submittedToken === "") {
        return false;
    }

    return hash_equals($sessionToken, $submittedToken);
}

/**
 * Validate a local relative redirect target to prevent open redirects.
 */
function resolveSafeLocalRedirect(?string $candidate, string $default = "../index.php"): string
{
    $target = trim((string) ($candidate ?? ""));
    if ($target === "" || preg_match('/[\r\n\\\\]/', $target)) {
        return $default;
    }

    if (str_starts_with($target, "//") || preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $target)) {
        return $default;
    }

    if (str_starts_with($target, "../") || str_starts_with($target, "/")) {
        return $target;
    }

    return $default;
}

/**
 * Resolve a safe relative page path within pages/ (supports optional ?id=N and #anchor).
 */
function resolveSafePagesReturnTarget(?string $candidate, string $default = "favorites.php"): string
{
    $target = trim((string) ($candidate ?? ""));
    $allowedPages = [
        "favorites.php",
        "movies.php",
        "characters.php",
        "comics.php",
        "search.php",
        "profile.php",
        "movie.php",
        "character.php",
        "comic.php",
    ];

    if ($target === "" || preg_match('/[\r\n\\\\]/', $target)) {
        return $default;
    }

    $parts = explode("#", $target, 2);
    $pageAndQuery = $parts[0];
    $anchor = $parts[1] ?? "";

    $queryParts = explode("?", $pageAndQuery, 2);
    $page = $queryParts[0];
    $query = $queryParts[1] ?? "";

    if (!in_array($page, $allowedPages, true)) {
        return $default;
    }

    $safeQuery = "";
    if ($query !== "" && preg_match('/^id=[1-9][0-9]*$/', $query)) {
        $safeQuery = "?" . $query;
    }

    if ($anchor !== "" && !preg_match('/^[a-zA-Z0-9_-]+$/', $anchor)) {
        return $page . $safeQuery;
    }

    return $page . $safeQuery . ($anchor !== "" ? "#" . $anchor : "");
}

/**
 * Map a favorite item type to its database table and column names.
 *
 * @return array{table: string, fk: string, entityTable: string}|null
 */
function getFavoriteConfig(string $itemType): ?array
{
    $configs = [
        "movie" => [
            "table" => "user_favorite_movies",
            "fk" => "movie_id",
            "entityTable" => "movies",
        ],
        "character" => [
            "table" => "user_favorite_characters",
            "fk" => "character_id",
            "entityTable" => "characters",
        ],
    ];

    return $configs[$itemType] ?? null;
}

/**
 * Fetch a map of [item_id => true] for all favorites of a given type for one user.
 *
 * @return array<int, bool>
 */
function getUserFavoriteIds(PDO $conn, int $userId, string $itemType): array
{
    $config = getFavoriteConfig($itemType);
    if ($config === null || $userId <= 0) {
        return [];
    }

    $stmt = $conn->prepare("SELECT {$config['fk']} FROM {$config['table']} WHERE user_id = ?");
    $stmt->execute([$userId]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $map = [];
    foreach ($ids as $id) {
        $map[(int) $id] = true;
    }

    return $map;
}

/**
 * Add or remove a movie or character favorite strictly for the authenticated user.
 *
 * @return array{ok: bool, status: string, message: string}
 */
function updateUserFavorite(PDO $conn, int $userId, string $itemType, int $itemId, string $action): array
{
    $config = getFavoriteConfig($itemType);
    if ($config === null || $userId <= 0 || $itemId <= 0 || !in_array($action, ["add", "remove"], true)) {
        return [
            "ok" => false,
            "status" => "invalid",
            "message" => "Invalid favorite request.",
        ];
    }

    if ($action === "add") {
        $existsStmt = $conn->prepare("SELECT id FROM {$config['entityTable']} WHERE id = ? LIMIT 1");
        $existsStmt->execute([$itemId]);
        if (!$existsStmt->fetch()) {
            return [
                "ok" => false,
                "status" => "not_found",
                "message" => "The selected item could not be found.",
            ];
        }

        $dupStmt = $conn->prepare(
            "SELECT 1 FROM {$config['table']} WHERE user_id = ? AND {$config['fk']} = ? LIMIT 1"
        );
        $dupStmt->execute([$userId, $itemId]);
        if ($dupStmt->fetch()) {
            return [
                "ok" => true,
                "status" => "already_exists",
                "message" => "This item is already in your favorites.",
            ];
        }

        $insertStmt = $conn->prepare(
            "INSERT IGNORE INTO {$config['table']} (user_id, {$config['fk']}) VALUES (?, ?)"
        );
        $insertStmt->execute([$userId, $itemId]);

        return [
            "ok" => true,
            "status" => "added",
            "message" => "Added to your favorites.",
        ];
    }

    $deleteStmt = $conn->prepare(
        "DELETE FROM {$config['table']} WHERE user_id = ? AND {$config['fk']} = ?"
    );
    $deleteStmt->execute([$userId, $itemId]);

    return [
        "ok" => true,
        "status" => "removed",
        "message" => "Removed from your favorites.",
    ];
}
