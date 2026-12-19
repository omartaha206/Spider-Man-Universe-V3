<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/token_helper.php";

ensureSessionStarted();
$csrfToken = getCsrfToken();
$colorMode = getCurrentColorMode();

$rawToken = trim((string) ($_POST["token"] ?? $_GET["token"] ?? ""));
$errors = [];
$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $errors[] = "Invalid security token. Please refresh the page and try again.";
    } else {
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($rawToken === "") {
            $errors[] = "A valid password reset token is required.";
        } elseif (strlen($newPassword) < 8) {
            $errors[] = "New password must be at least 8 characters.";
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = "Passwords do not match.";
        } else {
            $result = consumeUserSecurityToken(
                $conn,
                $rawToken,
                "password_reset",
                static function (int $userId) use ($conn, $newPassword): void {
                    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                    $upd->execute([$hash, $userId]);
                }
            );

            if ($result["ok"]) {
                $successMessage = "Your password has been updated securely. You can now log in with your new password.";
            } else {
                $errors[] = $result["error"] ?? "Invalid or expired reset token.";
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page auth-page--login theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, "UTF-8") ?>">
    <video class="auth-video-bg" autoplay muted loop playsinline controls preload="metadata" aria-label="Reset password background video with independent audio controls">
        <source src="../assets/vido/auth-background.mp4" type="video/mp4">
    </video>
    <div class="auth-video-overlay" aria-hidden="true"></div>
    <p class="auth-audio-note" role="note">Background video starts muted for browser autoplay. Use the video bar below to unmute or adjust volume.</p>
    <div class="auth-mode-corner">
        <?php renderColorModeToggle("../"); ?>
    </div>
    <?php renderAudioPlayer("../", "site-audio-player--auth-corner"); ?>
    <main class="container py-4 auth-main">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                <article class="card bg-dark border-secondary text-light auth-card">
                    <div class="card-body p-4 p-md-5">
                        <a href="../index.php" class="auth-brand">
                            <span class="auth-brand__title">SPIDER-MAN</span>
                            <span class="auth-brand__subtitle">ACCOUNT SECURITY</span>
                        </a>
                        <h1 class="mb-2">Reset Password</h1>
                        <p class="text-secondary mb-4">Choose a new password using your single-use reset token.</p>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= htmlspecialchars($err, ENT_QUOTES, "UTF-8") ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($successMessage !== ""): ?>
                            <div class="alert alert-success" role="status">
                                <?= htmlspecialchars($successMessage, ENT_QUOTES, "UTF-8") ?>
                            </div>
                            <a href="login.php" class="btn btn-primary w-100">Go to Login</a>
                        <?php elseif ($rawToken === ""): ?>
                            <div class="alert alert-warning" role="alert">
                                Missing reset token. Request a password reset from the Forgot Password page first.
                            </div>
                            <a href="forgot-password.php" class="btn btn-outline-light w-100">Forgot Password</a>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                                <input type="hidden" name="token" value="<?= htmlspecialchars($rawToken, ENT_QUOTES, "UTF-8") ?>">

                                <div class="mb-3">
                                    <label for="new-password" class="form-label">New Password</label>
                                    <input
                                        type="password"
                                        class="form-control profile-page__input"
                                        id="new-password"
                                        name="new_password"
                                        minlength="8"
                                        required
                                        autocomplete="new-password"
                                    >
                                </div>

                                <div class="mb-4">
                                    <label for="confirm-password" class="form-label">Confirm New Password</label>
                                    <input
                                        type="password"
                                        class="form-control profile-page__input"
                                        id="confirm-password"
                                        name="confirm_password"
                                        minlength="8"
                                        required
                                        autocomplete="new-password"
                                    >
                                </div>

                                <button type="submit" class="btn btn-primary w-100">Update Password</button>
                            </form>
                        <?php endif; ?>

                        <p class="text-secondary small mt-3 mb-0">
                            <a href="../index.php" class="text-secondary">Back to Homepage</a>
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </main>
</body>
</html>
