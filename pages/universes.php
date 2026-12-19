<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

$universesStmt = $conn->prepare("
    SELECT id, name, universe_code, description, image
    FROM universes
    ORDER BY id ASC
");
$universesStmt->execute();
$universes = $universesStmt->fetchAll();

// Fetch character associations grouped by universe_id.
$charUniStmt = $conn->prepare("
    SELECT cu.universe_id, c.id, c.name, c.alias, c.character_type, c.image
    FROM character_universes cu
    INNER JOIN characters c ON c.id = cu.character_id
    ORDER BY c.id ASC
");
$charUniStmt->execute();
$charsByUniverse = [];
foreach ($charUniStmt->fetchAll() as $row) {
    $charsByUniverse[(int) $row["universe_id"]][] = $row;
}

// Fetch comic associations grouped by universe_id.
$comicUniStmt = $conn->prepare("
    SELECT cu.universe_id, c.id, c.title, c.issue_number, c.publication_date
    FROM comic_universes cu
    INNER JOIN comics c ON c.id = cu.comic_id
    ORDER BY c.publication_date ASC
");
$comicUniStmt->execute();
$comicsByUniverse = [];
foreach ($comicUniStmt->fetchAll() as $row) {
    $comicsByUniverse[(int) $row["universe_id"]][] = $row;
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore the Spider-Man universes and the characters and comics connected to each world.">
    <title>Spider-Man Universes | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("universes", "../", $authUser); ?>

    <div class="site-shell universe-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero universe-page__hero" aria-labelledby="universes-hero-title">
                <img class="hero__background" src="../assets/images/branding/spider-verse-bg.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Worlds across the multiverse</p>
                    <h1 id="universes-hero-title">SPIDER-MAN UNIVERSES</h1>
                    <p class="hero__description">Explore every reality in the database, along with the heroes, villains, and comic issues that belong to each universe.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#universes-list">Explore Universes</a>
                        <a class="btn btn-outline-light" href="characters.php">Meet Characters</a>
                    </div>
                </div>
            </section>

            <section class="content-section" id="universes-list" aria-labelledby="universes-section-title">
                <h2 id="universes-section-title">Connected Universes</h2>

                <?php if (empty($universes)): ?>
                    <div class="card bg-dark border-secondary text-light mt-4 search-page__status">
                        <div class="card-body">
                            <p class="text-secondary mb-0">No universes are currently available in the database.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-4 mt-1">
                        <?php foreach ($universes as $universe): ?>
                            <?php
                            $uniId = (int) $universe["id"];
                            $uniImage = resolveSafeAssetPath($universe["image"] ?? null);
                            $uniChars = $charsByUniverse[$uniId] ?? [];
                            $uniComics = $comicsByUniverse[$uniId] ?? [];
                            ?>
                            <div class="col-12" id="universe-<?php echo $uniId; ?>">
                                <article class="card bg-dark border-secondary text-light profile-page__card">
                                    <div class="card-body p-4">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                            <div>
                                                <h3 class="h4 mb-1"><?php echo htmlspecialchars($universe["name"], ENT_QUOTES, "UTF-8"); ?></h3>
                                                <p class="text-secondary mb-0"><?php echo htmlspecialchars($universe["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
                                            </div>
                                            <?php if (!empty($universe["universe_code"])): ?>
                                                <span class="badge bg-danger"><?php echo htmlspecialchars($universe["universe_code"], ENT_QUOTES, "UTF-8"); ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($uniImage !== null): ?>
                                            <img src="../<?php echo htmlspecialchars($uniImage, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($universe["name"], ENT_QUOTES, "UTF-8"); ?>" class="img-fluid rounded mb-3" style="max-height: 240px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="universe-page__fallback-banner">
                                                <strong class="text-light"><?php echo htmlspecialchars($universe["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                <span class="small text-secondary"><?php echo count($uniChars); ?> Characters &middot; <?php echo count($uniComics); ?> Comics</span>
                                            </div>
                                        <?php endif; ?>

                                        <div class="row g-4 mt-1">
                                            <div class="col-12 col-lg-7">
                                                <h4 class="h6 text-light mb-3">Characters in this Universe (<?php echo count($uniChars); ?>)</h4>
                                                <?php if (empty($uniChars)): ?>
                                                    <p class="text-secondary small mb-0">No characters linked to this universe yet.</p>
                                                <?php else: ?>
                                                    <div class="row row-cols-1 row-cols-sm-2 g-2">
                                                        <?php foreach ($uniChars as $char): ?>
                                                            <?php $charImg = resolveSafeAssetPath($char["image"] ?? null); ?>
                                                            <div class="col">
                                                                <a href="character.php?id=<?php echo (int) $char["id"]; ?>" class="card bg-black bg-opacity-50 border-secondary text-light text-decoration-none p-2 d-flex flex-row align-items-center gap-2">
                                                                    <?php if ($charImg !== null): ?>
                                                                        <img src="../<?php echo htmlspecialchars($charImg, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($char["name"], ENT_QUOTES, "UTF-8"); ?>" class="rounded-circle" style="width: 44px; height: 44px; object-fit: cover; object-position: center 20%;">
                                                                    <?php endif; ?>
                                                                    <div class="min-w-0">
                                                                        <strong class="d-block text-truncate"><?php echo htmlspecialchars($char["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                                        <small class="text-secondary"><?php echo htmlspecialchars(ucfirst($char["character_type"] ?? ""), ENT_QUOTES, "UTF-8"); ?></small>
                                                                    </div>
                                                                </a>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="col-12 col-lg-5">
                                                <h4 class="h6 text-light mb-3">Comics in this Universe (<?php echo count($uniComics); ?>)</h4>
                                                <?php if (empty($uniComics)): ?>
                                                    <p class="text-secondary small mb-0">No comics linked to this universe yet.</p>
                                                <?php else: ?>
                                                    <ul class="list-unstyled text-secondary small mb-0">
                                                        <?php foreach ($uniComics as $comic): ?>
                                                            <li class="mb-2">
                                                                <a href="comic.php?id=<?php echo (int) $comic["id"]; ?>" class="text-light text-decoration-none">
                                                                    <?php echo htmlspecialchars($comic["title"] . (!empty($comic["issue_number"]) ? " " . $comic["issue_number"] : ""), ENT_QUOTES, "UTF-8"); ?>
                                                                </a>
                                                                <?php if (!empty($comic["publication_date"])): ?>
                                                                    (<?php echo date("Y", strtotime($comic["publication_date"])); ?>)
                                                                <?php endif; ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <?php renderFooter("../", "universes"); ?>
    </div>
</body>
</html>
