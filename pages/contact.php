<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = getCsrfToken();

$errors = [];
$flash = $_SESSION["contact_flash"] ?? null;
unset($_SESSION["contact_flash"]);

$formName = $authUser !== null ? (string) $authUser["username"] : "";
$formEmail = $authUser !== null ? (string) $authUser["email"] : "";
$formSubject = "";
$formMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $errors[] = "Invalid security token. Please refresh the page and try again.";
    } else {
        $formName = trim((string) ($_POST["name"] ?? ""));
        $formEmail = trim((string) ($_POST["email"] ?? ""));
        $formSubject = trim((string) ($_POST["subject"] ?? ""));
        $formMessage = trim((string) ($_POST["message"] ?? ""));

        if ($formName === "") {
            $errors[] = "Name is required.";
        } elseif (mb_strlen($formName) < 2 || mb_strlen($formName) > 100) {
            $errors[] = "Name must be between 2 and 100 characters.";
        }

        if ($formEmail === "" || !filter_var($formEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($formEmail) > 150) {
            $errors[] = "Please enter a valid email address.";
        }

        if ($formSubject === "") {
            $errors[] = "Subject is required.";
        } elseif (mb_strlen($formSubject) > 200) {
            $errors[] = "Subject must be 200 characters or fewer.";
        }

        if ($formMessage === "") {
            $errors[] = "Message is required.";
        } elseif (mb_strlen($formMessage) < 10 || mb_strlen($formMessage) > 5000) {
            $errors[] = "Message must be between 10 and 5000 characters.";
        }

        if (empty($errors)) {
            try {
                $stmt = $conn->prepare("
                    INSERT INTO contact_messages (user_id, name, email, subject, message)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $authUser !== null ? (int) $authUser["id"] : null,
                    $formName,
                    $formEmail,
                    $formSubject,
                    $formMessage,
                ]);

                $_SESSION["contact_flash"] = [
                    "type" => "success",
                    "message" => "Your message has been sent successfully. Thank you for reaching out!",
                ];

                header("Location: contact.php");
                exit;
            } catch (PDOException $e) {
                $errors[] = "Unable to submit your message right now. Please try again later.";
            }
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Contact the Spider-Man Universe V3 team with questions or feedback.">
    <title>Contact Us | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("contact", "../", $authUser); ?>

    <div class="site-shell contact-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero contact-page__hero" aria-labelledby="contact-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Get in touch</p>
                    <h1 id="contact-hero-title">CONTACT SPIDER-MAN UNIVERSE</h1>
                    <p class="hero__description">Have a question, feedback, or suggestion about the Spider-Man Universe? Send us a message below.</p>
                </div>
            </section>

            <section class="content-section" id="contact-form-section" aria-labelledby="contact-form-title">
                <div class="row justify-content-center">
                    <div class="col-12 col-lg-8">
                        <h2 id="contact-form-title">Send a Message</h2>

                        <?php if (is_array($flash) && !empty($flash["message"])): ?>
                            <div class="alert alert-<?php echo htmlspecialchars($flash["type"] ?? "info", ENT_QUOTES, "UTF-8"); ?> mt-3" role="status">
                                <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger mt-3" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?php echo htmlspecialchars($err, ENT_QUOTES, "UTF-8"); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <article class="card bg-dark border-secondary text-light profile-page__card mt-3">
                            <div class="card-body p-4">
                                <form method="post" action="contact.php">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">

                                    <div class="mb-3">
                                        <label for="contact-name" class="form-label">Name</label>
                                        <input
                                            type="text"
                                            class="form-control profile-page__input"
                                            id="contact-name"
                                            name="name"
                                            value="<?php echo htmlspecialchars($formName, ENT_QUOTES, "UTF-8"); ?>"
                                            minlength="2"
                                            maxlength="100"
                                            required
                                        >
                                    </div>

                                    <div class="mb-3">
                                        <label for="contact-email" class="form-label">Email Address</label>
                                        <input
                                            type="email"
                                            class="form-control profile-page__input"
                                            id="contact-email"
                                            name="email"
                                            value="<?php echo htmlspecialchars($formEmail, ENT_QUOTES, "UTF-8"); ?>"
                                            maxlength="150"
                                            required
                                        >
                                    </div>

                                    <div class="mb-3">
                                        <label for="contact-subject" class="form-label">Subject</label>
                                        <input
                                            type="text"
                                            class="form-control profile-page__input"
                                            id="contact-subject"
                                            name="subject"
                                            value="<?php echo htmlspecialchars($formSubject, ENT_QUOTES, "UTF-8"); ?>"
                                            maxlength="200"
                                            required
                                        >
                                    </div>

                                    <div class="mb-4">
                                        <label for="contact-message" class="form-label">Message</label>
                                        <textarea
                                            class="form-control profile-page__input"
                                            id="contact-message"
                                            name="message"
                                            rows="5"
                                            minlength="10"
                                            maxlength="5000"
                                            required
                                        ><?php echo htmlspecialchars($formMessage, ENT_QUOTES, "UTF-8"); ?></textarea>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Send Message</button>
                                </form>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <?php renderFooter("../", "contact"); ?>
    </div>
</body>
</html>
