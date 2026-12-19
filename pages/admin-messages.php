<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);

if ($authUser === null) {
    header("Location: ../auth/login.php?redirect=" . urlencode("../pages/admin-messages.php"));
    exit;
}

if (!isUserAdmin($authUser)) {
    http_response_code(403);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Access Denied | Spider-Man Universe V3</title>
        <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body class="auth-page d-flex align-items-center theme-<?php echo htmlspecialchars(getCurrentColorMode(), ENT_QUOTES, "UTF-8"); ?>">
        <div class="auth-mode-corner">
            <?php renderColorModeToggle("../"); ?>
        </div>
        <main class="container py-5 auth-main">
            <div class="alert alert-danger" role="alert">
                Access denied. Administrator permissions are required to view submitted messages.
            </div>
            <a href="../index.php" class="btn btn-outline-light">Return to Homepage</a>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = getCsrfToken();
$flash = $_SESSION["admin_messages_flash"] ?? null;
unset($_SESSION["admin_messages_flash"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    $msgId = filter_input(INPUT_POST, "message_id", FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1],
    ]);
    $newStatus = trim((string) ($_POST["status"] ?? ""));
    $allowedStatuses = ["new", "read", "replied"];

    if ($msgId !== false && $msgId !== null && in_array($newStatus, $allowedStatuses, true)) {
        $upd = $conn->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
        $upd->execute([$newStatus, (int) $msgId]);
        $_SESSION["admin_messages_flash"] = [
            "type" => "success",
            "message" => "Message status updated.",
        ];
    }

    header("Location: admin-messages.php");
    exit;
}

$messagesStmt = $conn->prepare("
    SELECT
        cm.id,
        cm.user_id,
        cm.name,
        cm.email,
        cm.subject,
        cm.message,
        cm.status,
        cm.created_at,
        u.username AS registered_username
    FROM contact_messages cm
    LEFT JOIN users u ON u.id = cm.user_id
    ORDER BY cm.created_at DESC, cm.id DESC
");
$messagesStmt->execute();
$messages = $messagesStmt->fetchAll();

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Administrator review console for Spider-Man Universe contact messages.">
    <title>Submitted Messages (Admin) | Spider-Man Universe V3</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("admin-messages", "../", $authUser); ?>

    <div class="site-shell">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="content-section" aria-labelledby="admin-messages-title">
                <h1 id="admin-messages-title" class="h2 mb-3">Submitted Contact Messages (<?php echo count($messages); ?>)</h1>

                <?php if (is_array($flash) && !empty($flash["message"])): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($flash["type"] ?? "info", ENT_QUOTES, "UTF-8"); ?>" role="status">
                        <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($messages)): ?>
                    <div class="card bg-dark border-secondary text-light search-page__status">
                        <div class="card-body">
                            <p class="text-secondary mb-0">No contact messages have been submitted yet.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($messages as $msg): ?>
                            <div class="col-12">
                                <article class="card bg-dark border-secondary text-light profile-page__card">
                                    <div class="card-body p-4">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <h2 class="h5 mb-1"><?php echo htmlspecialchars($msg["subject"] ?? "No Subject", ENT_QUOTES, "UTF-8"); ?></h2>
                                                <p class="small text-secondary mb-0">
                                                    From <strong class="text-light"><?php echo htmlspecialchars($msg["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                    (<?php echo htmlspecialchars($msg["email"], ENT_QUOTES, "UTF-8"); ?>)
                                                    <?php if (!empty($msg["registered_username"])): ?>
                                                        &middot; Account: <?php echo htmlspecialchars($msg["registered_username"], ENT_QUOTES, "UTF-8"); ?>
                                                    <?php endif; ?>
                                                    &middot; <?php echo htmlspecialchars(date("M j, Y H:i", strtotime($msg["created_at"])), ENT_QUOTES, "UTF-8"); ?>
                                                </p>
                                            </div>
                                            <span class="badge bg-<?php echo $msg["status"] === "replied" ? "success" : ($msg["status"] === "read" ? "info" : "danger"); ?>">
                                                <?php echo htmlspecialchars(ucfirst($msg["status"] ?? "new"), ENT_QUOTES, "UTF-8"); ?>
                                            </span>
                                        </div>

                                        <p class="text-light mt-3 mb-3"><?php echo nl2br(htmlspecialchars($msg["message"], ENT_QUOTES, "UTF-8")); ?></p>

                                        <form method="post" action="admin-messages.php" class="d-flex flex-wrap align-items-center gap-2">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="message_id" value="<?php echo (int) $msg["id"]; ?>">
                                            <select name="status" class="form-select form-select-sm profile-page__input" style="width: auto;">
                                                <?php foreach (["new", "read", "replied"] as $statusOpt): ?>
                                                    <option value="<?php echo $statusOpt; ?>" <?php echo ($msg["status"] ?? "new") === $statusOpt ? "selected" : ""; ?>>
                                                        <?php echo ucfirst($statusOpt); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-outline-light btn-sm">Update Status</button>
                                        </form>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <?php renderFooter("../", "admin-messages"); ?>
    </div>
</body>
</html>
