<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";
require_once __DIR__ . "/../config/token_helper.php";
require_once __DIR__ . "/../config/mail.php";

$authUser = getCurrentAuthUser($conn);
$csrfToken = getCsrfToken();
$colorMode = getCurrentColorMode();
$mailConfigured = isMailConfigured();

$rawToken = trim((string) ($_POST["token"] ?? $_GET["token"] ?? ""));
$errors = [];
$statusMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $errors[] = "Invalid security token. Please refresh the page and try again.";
    } else {
        $action = trim((string) ($_POST["action"] ?? ""));

        if ($action === "verify" && $rawToken !== "") {
            $result = consumeUserSecurityToken(
                $conn,
                $rawToken,
                "email_verification",
                static function (int $userId) use ($conn): void {
                    $upd = $conn->prepare("UPDATE users SET email_verified_at = NOW() WHERE id = ?");
                    $upd->execute([$userId]);
                }
            );

            if ($result["ok"]) {
                $statusMessage = "Your email address has been verified successfully.";
                $rawToken = "";
            } else {
                $errors[] = $result["error"] ?? "Invalid or expired verification token.";
            }
        } elseif ($action === "request") {
            if ($authUser === null) {
                header("Location: login.php?redirect=" . urlencode("../auth/verify-email.php"));
                exit;
            }

            try {
                $newToken = createUserSecurityToken($conn, (int) $authUser["id"], "email_verification", 1440);
                if ($mailConfigured) {
                    $mailCfg = getMailConfig();
                    $verifyLink = $mailCfg["app_base_url"] . "/auth/verify-email.php?token=" . urlencode($newToken);
                    $mailBody = "Hello " . $authUser["username"] . ",\n\nVerify your email address using this single-use link (valid for 24 hours):\n\n"
                        . $verifyLink . "\n";
                    $delivery = sendAppEmail((string) $authUser["email"], "Verify Your Email | Spider-Man Universe V3", $mailBody);
                    if ($delivery["sent"]) {
                        $statusMessage = "A verification link has been sent to your email address.";
                    } else {
                        $errors[] = "Verification token created, but SMTP delivery failed. Please check SMTP configuration.";
                    }
                } else {
                    $statusMessage = "A 24-hour verification token has been generated and stored securely for your account. Note: Outbound SMTP email delivery is not configured in this local environment, so no email was sent (configure SMTP_* environment variables to enable delivery).";
                }
            } catch (Throwable $e) {
                $errors[] = "Unable to generate verification token right now.";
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
    <title>Email Verification | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page auth-page--register theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, "UTF-8") ?>">
    <video class="auth-video-bg" autoplay muted loop playsinline controls preload="metadata" aria-label="Email verification background video with independent audio controls">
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
                        <h1 class="mb-2">Email Verification</h1>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= htmlspecialchars($err, ENT_QUOTES, "UTF-8") ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($statusMessage !== ""): ?>
                            <div class="alert alert-info" role="status">
                                <?= htmlspecialchars($statusMessage, ENT_QUOTES, "UTF-8") ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($rawToken !== ""): ?>
                            <p class="text-secondary mb-4">Confirm below to verify your email address with your single-use verification token.</p>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                                <input type="hidden" name="action" value="verify">
                                <input type="hidden" name="token" value="<?= htmlspecialchars($rawToken, ENT_QUOTES, "UTF-8") ?>">
                                <button type="submit" class="btn btn-primary w-100 mb-3">Confirm Email Verification</button>
                            </form>
                        <?php elseif ($authUser !== null): ?>
                            <p class="text-secondary mb-4">Generate a secure 24-hour verification token for <strong class="text-light"><?= htmlspecialchars($authUser["email"], ENT_QUOTES, "UTF-8") ?></strong>.</p>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
                                <input type="hidden" name="action" value="request">
                                <button type="submit" class="btn btn-primary w-100 mb-3">Request Verification Email</button>
                            </form>
                        <?php else: ?>
                            <p class="text-secondary mb-4">Log in to manage your email verification status, or open a verification link containing a valid token.</p>
                            <a href="login.php?redirect=<?= urlencode("../auth/verify-email.php") ?>" class="btn btn-primary w-100 mb-3">Login</a>
                        <?php endif; ?>

                        <p class="text-secondary small mb-0">
                            <a href="../pages/profile.php" class="text-light">Go to Profile</a> &middot;
                            <a href="../index.php" class="text-secondary">Homepage</a>
                        </p>
                    </div>
                </article>
            </div>
        </div>
    </main>
</body>
</html>
