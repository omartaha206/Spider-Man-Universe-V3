<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

ensureSessionStarted();
$colorMode = getCurrentColorMode();
$csrfToken = getCsrfToken();
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $username = trim($_POST["username"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if (empty($username) || empty($email) || empty($password)) {
            $error = "All fields are required.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = "Invalid email address.";

        } elseif (strlen($username) < 3 || strlen($username) > 50 || !preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
            $error = "Username must be 3-50 characters and contain only letters, numbers, underscores, dots, or hyphens.";

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } else {
        try {
            $check = $conn->prepare(
                "SELECT id FROM users WHERE username = ? OR email = ?"
            );

            $check->execute([$username, $email]);

            if ($check->fetch()) {
                $error = "Username or email already exists.";

            } else {
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users (username, email, password_hash)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $username,
                    $email,
                    $password_hash
                ]);

                session_regenerate_id(true);

                $_SESSION["user_id"] = $conn->lastInsertId();
                $_SESSION["username"] = $username;

                header("Location: choose-identity.php");
                exit;
            }

        } catch (PDOException $e) {
            $error = "Something went wrong. Please try again.";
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
    <title>Create Account | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="auth-page auth-page--register theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, 'UTF-8') ?>">
    <video class="auth-video-bg" autoplay muted loop playsinline controls preload="metadata" poster="../assets/images/branding/register-bg.jpg" aria-label="Register background video with independent audio controls">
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
                            <span class="auth-brand__subtitle">UNIVERSE V3</span>
                        </a>
                        <h1 class="mb-2">Create Your Account</h1>
                        <p class="text-secondary mb-4">Save favorite movies and characters, customize your profile, and pick your Spider-Man identity.</p>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-3">
                                <label for="reg-username" class="form-label">Username</label>
                                <input
                                    type="text"
                                    class="form-control profile-page__input"
                                    id="reg-username"
                                    name="username"
                                    placeholder="Choose a username"
                                    minlength="3"
                                    maxlength="50"
                                    required
                                    autocomplete="username"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="reg-email" class="form-label">Email Address</label>
                                <input
                                    type="email"
                                    class="form-control profile-page__input"
                                    id="reg-email"
                                    name="email"
                                    placeholder="you@example.com"
                                    required
                                    autocomplete="email"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="reg-password" class="form-label">Password</label>
                                <input
                                    type="password"
                                    class="form-control profile-page__input"
                                    id="reg-password"
                                    name="password"
                                    placeholder="Password (min. 8 characters)"
                                    minlength="8"
                                    required
                                    autocomplete="new-password"
                                >
                            </div>

                            <div class="mb-4">
                                <label for="reg-confirm-password" class="form-label">Confirm Password</label>
                                <input
                                    type="password"
                                    class="form-control profile-page__input"
                                    id="reg-confirm-password"
                                    name="confirm_password"
                                    placeholder="Re-enter your password"
                                    minlength="8"
                                    required
                                    autocomplete="new-password"
                                >
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">Create Account</button>
                        </form>

                        <p class="text-secondary small mb-2">
                            Already have an account?
                            <a href="login.php" class="text-light fw-semibold">Login</a>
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