<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/token_helper.php";
require_once __DIR__ . "/../config/mail.php";

ensureSessionStarted();
$csrfToken = getCsrfToken();
$colorMode = getCurrentColorMode();

$errors = [];
$submittedMessage = "";
$mailConfigured = isMailConfigured();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $errors[] = "Invalid security token. Please refresh the page and try again.";
    } else {
        $email = trim((string) ($_POST["email"] ?? ""));

        if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        } else {
            try {
                $stmt = $conn->prepare("
                    SELECT id, email
                    FROM users
                    WHERE email = ? AND is_active = 1
                    LIMIT 1
                ");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    // Generate and store a hashed 30-minute reset token; raw token is never stored.
                    $rawToken = createUserSecurityToken($conn, (int) $user["id"], "password_reset", 30);
                    if ($mailConfigured) {
                        $mailCfg = getMailConfig();
                        $resetLink = $mailCfg["app_base_url"] . "/auth/reset-password.php?token=" . urlencode($rawToken);
                        $mailBody = "Hello,\n\nUse the single-use link below within 30 minutes to reset your Spider-Man Universe password:\n\n"
                            . $resetLink . "\n\nIf you did not request this, you can safely ignore this message.\n";
                        sendAppEmail((string) $user["email"], "Password Reset | Spider-Man Universe V3", $mailBody);
                    }
                }

                // Generic response so account existence is never disclosed.
                if ($mailConfigured) {
                    $submittedMessage = "If an active account matches that email address, a password reset link has been sent.";
                } else {
                    $submittedMessage = "If an active account matches that email address, a secure password reset token has been generated. Note: Outbound SMTP email delivery is not configured in this local environment, so no email was sent (configure SMTP_* environment variables to enable delivery).";
                }
            } catch (Throwable $e) {
                $errors[] = "Unable to process your request right now. Please try again later.";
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
    <title>Forgot Password | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page auth-page--login theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, "UTF-8") ?>">
    <video class="auth-video-bg" autoplay muted loop playsinline controls preload="metadata" aria-label="Password recovery background video with independent audio controls">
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
                            <span class="auth-brand__subtitle">ACCOUNT RECOVERY</span>
                        </a>
                        <h1 class="mb-2">Forgot Password</h1>
                        <p class="text-secondary mb-4">Enter your registered email address to request a secure, time-limited password reset token.</p>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= htmlspecialchars($err, ENT_QUOTES, "UTF-8") ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($submittedMessage !== ""): ?>
                            <div class="alert alert-info" role="status">
                                <?= htmlspecialchars($submittedMessage, ENT_QUOTES, "UTF-8") ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">

                            <div class="mb-4">
                                <label for="recovery-email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    class="form-control profile-page__input"
                                    id="recovery-email"
                                    name="email"
                                    required
                                    autocomplete="email"
                                >
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">Request Reset Link</button>
                        </form>

                        <p class="text-secondary small mb-2">
                            Remembered your password?
                            <a href="login.php" class="text-light">Login</a>
                        </p>
                        <p class="text-secondary small mb-0">
                            <a href="../index.php" class="text-secondary">Back to Homepage</a>
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </main>
</body>
</html>
