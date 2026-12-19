<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

$comicId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);

$comic = null;
$universes = [];
$characters = [];

if ($comicId !== false && $comicId !== null) {
    $stmt = $conn->prepare("
        SELECT id, title, issue_number, publication_date, writer, artist, publisher, description, cover_image
        FROM comics
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $comicId]);
    $comic = $stmt->fetch() ?: null;

    if ($comic !== null) {
        $uniStmt = $conn->prepare("
            SELECT u.id, u.name, u.universe_code
            FROM comic_universes cu
            INNER JOIN universes u ON u.id = cu.universe_id
            WHERE cu.comic_id = ?
            ORDER BY u.id ASC
        ");
        $uniStmt->execute([(int) $comicId]);
        $universes = $uniStmt->fetchAll();

        $charStmt = $conn->prepare("
            SELECT c.id, c.name, c.alias, c.image, cc.character_role
            FROM comic_characters cc
            INNER JOIN characters c ON c.id = cc.character_id
            WHERE cc.comic_id = ?
            ORDER BY c.id ASC
        ");
        $charStmt->execute([(int) $comicId]);
        $characters = $charStmt->fetchAll();
    }
}

if ($comic === null) {
    http_response_code(404);
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore Spider-Man comic issue details, creators, universes, and featured characters.">
    <title><?php echo $comic !== null ? htmlspecialchars($comic["title"] . (!empty($comic["issue_number"]) ? " " . $comic["issue_number"] : ""), ENT_QUOTES, "UTF-8") . " | " : "Comic Not Found | "; ?>Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("comics", "../", $authUser); ?>

    <div class="site-shell detail-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <?php if ($comic === null): ?>
                <section class="content-section">
                    <h1>Comic Issue Not Found</h1>
                    <p class="text-secondary mt-3">The requested comic issue could not be found in the database.</p>
                    <a class="btn btn-primary mt-2" href="comics.php#latest-comics">Back to Comics</a>
                </section>
            <?php else: ?>
                <?php
                $coverPath = resolveSafeAssetPath($comic["cover_image"] ?? null);
                $pubDate = !empty($comic["publication_date"]) ? date("F j, Y", strtotime($comic["publication_date"])) : "Unknown";
                ?>
                <section class="hero detail-page__hero" aria-labelledby="comic-detail-title">
                    <img class="hero__background" src="../assets/images/Backgrounds/register-bg.jpeg" alt="" aria-hidden="true">
                    <div class="hero__content">
                        <p class="hero__eyebrow"><?php echo htmlspecialchars($comic["publisher"] ?? "Marvel Comics", ENT_QUOTES, "UTF-8"); ?></p>
                        <h1 id="comic-detail-title">
                            <?php echo htmlspecialchars($comic["title"], ENT_QUOTES, "UTF-8"); ?>
                            <?php if (!empty($comic["issue_number"])): ?>
                                <?php echo htmlspecialchars(" " . $comic["issue_number"], ENT_QUOTES, "UTF-8"); ?>
                            <?php endif; ?>
                        </h1>
                        <p class="hero__description"><?php echo htmlspecialchars($comic["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
                        <div class="hero__actions">
                            <a class="btn btn-outline-light" href="comics.php#latest-comics">Back to Comics</a>
                        </div>
                    </div>
                </section>

                <section class="content-section">
                    <div class="row g-4 align-items-start">
                        <div class="col-12 col-md-4">
                            <div class="detail-page__poster-frame">
                                <?php if ($coverPath !== null): ?>
                                    <img
                                        class="detail-page__poster-img"
                                        src="../<?php echo htmlspecialchars($coverPath, ENT_QUOTES, "UTF-8"); ?>"
                                        alt="<?php echo htmlspecialchars($comic["title"] . " cover", ENT_QUOTES, "UTF-8"); ?>"
                                    >
                                <?php else: ?>
                                    <div class="search-page__media-placeholder" style="min-height: 320px;">
                                        <?php if (!empty($comic["issue_number"])): ?>
                                            <span class="badge bg-danger mb-2"><?php echo htmlspecialchars($comic["issue_number"], ENT_QUOTES, "UTF-8"); ?></span>
                                        <?php endif; ?>
                                        <strong class="text-light"><?php echo htmlspecialchars($comic["title"], ENT_QUOTES, "UTF-8"); ?></strong>
                                        <small class="text-secondary mt-1">Cover image unavailable</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-8">
                            <article class="card bg-dark border-secondary text-light profile-page__card">
                                <div class="card-body p-4">
                                    <h2 class="h4 mb-3">Issue Credits &amp; Info</h2>
                                    <ul class="list-unstyled text-secondary mb-4">
                                        <li class="mb-2"><strong class="text-light">Issue Number:</strong> <?php echo htmlspecialchars($comic["issue_number"] ?? "N/A", ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Publication Date:</strong> <?php echo htmlspecialchars($pubDate, ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Writer:</strong> <?php echo htmlspecialchars($comic["writer"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Artist:</strong> <?php echo htmlspecialchars($comic["artist"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Publisher:</strong> <?php echo htmlspecialchars($comic["publisher"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                    </ul>

                                    <?php if (!empty($universes)): ?>
                                        <h3 class="h6 text-light mb-2">Universes</h3>
                                        <div class="d-flex flex-wrap gap-2 mb-4">
                                            <?php foreach ($universes as $uni): ?>
                                                <a href="universes.php#universe-<?php echo (int) $uni["id"]; ?>" class="badge bg-primary text-decoration-none">
                                                    <?php echo htmlspecialchars($uni["name"], ENT_QUOTES, "UTF-8"); ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($characters)): ?>
                                        <h3 class="h6 text-light mb-3">Featured Characters</h3>
                                        <div class="row row-cols-1 row-cols-sm-2 g-3">
                                            <?php foreach ($characters as $char): ?>
                                                <?php $charImg = resolveSafeAssetPath($char["image"] ?? null); ?>
                                                <div class="col">
                                                    <a href="character.php?id=<?php echo (int) $char["id"]; ?>" class="card bg-black bg-opacity-50 border-secondary text-light text-decoration-none p-2 d-flex flex-row align-items-center gap-3">
                                                        <?php if ($charImg !== null): ?>
                                                            <img src="../<?php echo htmlspecialchars($charImg, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($char["name"], ENT_QUOTES, "UTF-8"); ?>" class="rounded-circle" style="width: 52px; height: 52px; object-fit: cover; object-position: center 20%;">
                                                        <?php endif; ?>
                                                        <div>
                                                            <strong class="d-block"><?php echo htmlspecialchars($char["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                            <small class="text-secondary"><?php echo htmlspecialchars($char["character_role"] ?? $char["alias"] ?? "", ENT_QUOTES, "UTF-8"); ?></small>
                                                        </div>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>

        <?php renderFooter("../", "comics"); ?>
    </div>
</body>
</html>
