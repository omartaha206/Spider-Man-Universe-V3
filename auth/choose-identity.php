<?php
session_start();

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

ensureSessionStarted();
$colorMode = getCurrentColorMode();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$csrfToken = getCsrfToken();
$error = "";

$allowedIdentities = [
    "Peter Parker",
    "Miles Morales",
    "Gwen Stacy",
    "Miguel O'Hara",
    "Eddie Brock/Venom"
];

$placeholders = implode(",", array_fill(0, count($allowedIdentities), "?"));

$stmt = $conn->prepare(
    "SELECT id, name, real_name, image
     FROM characters
     WHERE name IN ($placeholders)
     ORDER BY id"
);

$stmt->execute($allowedIdentities);
$characters = $stmt->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $error = "Invalid security token. Please refresh the page and try again.";
    } else {
        $identityId = filter_input(INPUT_POST, "identity_id", FILTER_VALIDATE_INT);

    if (!$identityId) {
        $error = "Please select a valid identity.";
    } else {
        $check = $conn->prepare(
            "SELECT id FROM characters
             WHERE id = ? AND name IN ($placeholders)"
        );

        $check->execute(array_merge([$identityId], $allowedIdentities));

        if (!$check->fetch()) {
            $error = "Invalid Spider Identity.";
        } else {
            $update = $conn->prepare(
                "UPDATE users
                 SET spider_identity_id = ?
                 WHERE id = ?"
            );

            $update->execute([
                $identityId,
                $_SESSION["user_id"]
            ]);

header("Location: ../index.php");         
   exit;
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
    <title>Choose Your Spider Identity | Spider-Man Universe</title>
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="auth-page auth-page--identity theme-<?= htmlspecialchars($colorMode, ENT_QUOTES, 'UTF-8') ?>">
    <div class="auth-mode-corner">
        <?php renderColorModeToggle("../"); ?>
    </div>
    <?php renderAudioPlayer("../", "site-audio-player--auth-corner"); ?>
    <main class="container py-4 auth-main">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <article class="card bg-dark border-secondary text-light auth-card">
                    <div class="card-body p-4 p-md-5">
                        <a href="../index.php" class="auth-brand">
                            <span class="auth-brand__title">SPIDER-MAN</span>
                            <span class="auth-brand__subtitle">UNIVERSE V3</span>
                        </a>
                        <h1 class="mb-2">Choose Your Spider Identity</h1>
                        <p class="text-secondary mb-4">Every Spider-Man has a story. Choose your hero to personalize your profile and interface theme.</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
                                <?php foreach ($characters as $character): ?>
                                    <div class="col">
                                        <label class="card h-100 text-light p-3 d-flex flex-column align-items-center text-center auth-identity-option">
                                            <?php if (!empty($character["image"])): ?>
                                                <img
                                                    src="../<?= htmlspecialchars($character["image"], ENT_QUOTES, 'UTF-8') ?>"
                                                    alt="<?= htmlspecialchars($character["name"], ENT_QUOTES, 'UTF-8') ?>"
                                                    class="auth-identity-option__avatar mb-3"
                                                >
                                            <?php endif; ?>
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="radio"
                                                    name="identity_id"
                                                    value="<?= (int) $character["id"] ?>"
                                                    required
                                                >
                                                <strong class="form-check-label">
                                                    <?= htmlspecialchars($character["name"], ENT_QUOTES, 'UTF-8') ?>
                                                </strong>
                                            </div>
                                            <small class="text-secondary mt-1">
                                                <?= htmlspecialchars($character["real_name"] ?? "", ENT_QUOTES, 'UTF-8') ?>
                                            </small>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="submit" class="btn btn-primary px-4">Confirm My Identity</button>
                        </form>
                    </div>
                </article>
            </div>
        </div>
    </main>
</body>
</html>