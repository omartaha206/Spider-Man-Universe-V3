<?php

session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

ensureSessionStarted();
$colorMode = getCurrentColorMode();
$csrfToken = getCsrfToken();
$error = "";
$redirectTarget = resolveSafeLocalRedirect($_POST["redirect"] ?? $_GET["redirect"] ?? "", "../index.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $login = trim($_POST["login"] ?? "");
        $password = $_POST["password"] ?? "";

    if (empty($login) || empty($password)) {

        $error = "Please enter your username/email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, username, email, role_id, password_hash, is_active
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        $stmt->execute([$login, $login]);

        $user = $stmt->fetch();

        if (
            $user &&
            password_verify($password, $user["password_hash"]) &&
            $user["is_active"] == 1
        ) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role_id"] = $user["role_id"];

            header("Location: " . $redirectTarget);
            exit;

        } else {

            $error = "Invalid login credentials.";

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
    <title>Login | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="auth-page auth-page--login theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, 'UTF-8') ?>">
    <video class="auth-video-bg" autoplay muted loop playsinline controls preload="metadata" poster="../assets/images/branding/login-bg.jpg" aria-label="Login background video with independent audio controls">
        <source src="../assets/vido/auth-background.mp4" type="video/mp4">
    </video>
    <div class="auth-video-overlay" aria-hidden="true"></div>
    <p class="auth-audio-note" role="note">Background video starts muted for browser autoplay. Use the video bar below to unmute or adjust volume.</p>
    <div class="auth-mode-corner">
        <?php renderColorModeToggle("../"); ?>
    </div>
    <main class="container py-4 auth-main">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                <article class="card bg-dark border-secondary text-light auth-card">
                    <div class="card-body p-4 p-md-5">
                        <a href="../index.php" class="auth-brand">
                            <span class="auth-brand__title">SPIDER-MAN</span>
                            <span class="auth-brand__subtitle">UNIVERSE V3</span>
                        </a>
                        <h1 class="mb-2">Welcome Back, Spider-Man!</h1>
                        <p class="text-secondary mb-4">Enter your credentials to access your universe, favorites, and identity theme.</p>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTarget, ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="login" class="form-label">Username or Email</label>
                                <input
                                    type="text"
                                    class="form-control profile-page__input"
                                    id="login"
                                    name="login"
                                    placeholder="Enter username or email"
                                    required
                                    autocomplete="username"
                                >
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input
                                    type="password"
                                    class="form-control profile-page__input"
                                    id="password"
                                    name="password"
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                            </div>

                            <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                        </form>

                        <p class="text-secondary small mb-2">
                            Don't have an account?
                            <a href="register.php" class="text-light fw-semibold">Create Account</a>
                        </p>
                        <p class="text-secondary small mb-2">
                            <a href="forgot-password.php" class="text-light">Forgot your password?</a>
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