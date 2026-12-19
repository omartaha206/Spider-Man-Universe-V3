<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

$comicsQuery = $conn->prepare("
    SELECT
        id,
        title,
        issue_number,
        publication_date,
        writer,
        artist,
        publisher,
        description,
        cover_image
    FROM comics
    ORDER BY publication_date ASC
    LIMIT 5
");

$comicsQuery->execute();

$comics = $comicsQuery->fetchAll();

// Load linked universes and featured characters for comics.
$comicUniversesStmt = $conn->prepare("
    SELECT cu.comic_id, u.id AS universe_id, u.name AS universe_name
    FROM comic_universes cu
    INNER JOIN universes u ON u.id = cu.universe_id
    ORDER BY u.id ASC
");
$comicUniversesStmt->execute();
$universesByComic = [];
foreach ($comicUniversesStmt->fetchAll() as $uRow) {
    $universesByComic[(int) $uRow["comic_id"]][] = $uRow;
}

$comicCharsStmt = $conn->prepare("
    SELECT cc.comic_id, c.id AS character_id, c.name AS character_name
    FROM comic_characters cc
    INNER JOIN characters c ON c.id = cc.character_id
    ORDER BY c.id ASC
");
$comicCharsStmt->execute();
$charsByComic = [];
foreach ($comicCharsStmt->fetchAll() as $cRow) {
    $charsByComic[(int) $cRow["comic_id"]][] = $cRow;
}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore Spider-Man comic book issues, Spider-Man-inspired artwork, Marvel imagery, and the heroes and villains of this universe.">
    <title>Comics &amp; Artwork | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("comics", "../", $authUser); ?>

    <div class="site-shell comics-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero comics-page__hero" aria-labelledby="comics-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/register-bg.jpeg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Art, heroes, and legends</p>
                    <h1 id="comics-hero-title">SPIDER-MAN COMICS &amp; ARTWORK</h1>
                    <p class="hero__description">Explore Spider-Man-inspired illustrations, classic comic book issues, the wider Marvel universe, and the villains who challenge its heroes.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#artwork-gallery">Explore the Artwork</a>
                        <a class="btn btn-outline-light" href="characters.php">Meet the Characters</a>
                    </div>
                </div>
            </section>

            <section class="content-section" id="latest-comics" aria-labelledby="classic-comics-title">
                <h2 id="classic-comics-title">Classic Spider-Man Comics</h2>
                <p class="comics-page__note">Featured early Spider-Man comic book issues from the database.</p>

                <?php if (empty($comics)): ?>
                    <p class="text-secondary mt-3">No comic issues found in the database.</p>
                <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1 comics-page__grid">
                    <?php foreach ($comics as $comic): ?>
                        <?php
                        $relativeCoverPath = resolveSafeAssetPath($comic["cover_image"] ?? null);
                        $hasValidCover = $relativeCoverPath !== null;
                        $publicationDate = $comic["publication_date"] ?? "";
                        $formattedDate = $publicationDate !== "" ? date("F j, Y", strtotime($publicationDate)) : "Unknown";
                        $comicId = (int) $comic["id"];
                        $comicUnis = $universesByComic[$comicId] ?? [];
                        $comicChars = $charsByComic[$comicId] ?? [];
                        ?>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light comics-page__card">
                                <div class="comics-page__cover-frame">
                                    <?php if ($hasValidCover): ?>
                                        <img
                                            class="card-img-top comics-page__cover-img"
                                            src="../<?php echo htmlspecialchars($relativeCoverPath, ENT_QUOTES, "UTF-8"); ?>"
                                            alt="<?php echo htmlspecialchars($comic["title"] . (!empty($comic["issue_number"]) ? " " . $comic["issue_number"] : "") . " cover", ENT_QUOTES, "UTF-8"); ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    <?php else: ?>
                                        <div class="d-flex flex-column justify-content-center align-items-center text-center p-4 w-100 h-100 bg-black bg-opacity-50 rounded-2">
                                            <?php if (!empty($comic["issue_number"])): ?>
                                                <span class="badge bg-danger mb-2">
                                                    <?php echo htmlspecialchars($comic["issue_number"], ENT_QUOTES, "UTF-8"); ?>
                                                </span>
                                            <?php endif; ?>
                                            <strong class="text-light">
                                                <?php echo htmlspecialchars($comic["title"], ENT_QUOTES, "UTF-8"); ?>
                                            </strong>
                                            <small class="text-secondary mt-1">
                                                <?php echo htmlspecialchars($comic["publisher"] ?? "Marvel Comics", ENT_QUOTES, "UTF-8"); ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="card-body d-flex flex-column">
                                    <h3 class="card-title h5">
                                        <a href="comic.php?id=<?php echo $comicId; ?>" class="text-light text-decoration-none">
                                            <?php echo htmlspecialchars($comic["title"], ENT_QUOTES, "UTF-8"); ?>
                                        </a>
                                        <?php if (!empty($comic["issue_number"])): ?>
                                            <span class="badge bg-danger ms-2">
                                                <?php echo htmlspecialchars($comic["issue_number"], ENT_QUOTES, "UTF-8"); ?>
                                            </span>
                                        <?php endif; ?>
                                    </h3>

                                    <p class="card-text text-secondary">
                                        <?php echo htmlspecialchars($comic["description"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                    </p>

                                    <?php if (!empty($comicUnis) || !empty($comicChars)): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <?php foreach ($comicUnis as $uni): ?>
                                                <a href="universes.php#universe-<?php echo (int) $uni["universe_id"]; ?>" class="badge bg-primary text-decoration-none">
                                                    <?php echo htmlspecialchars($uni["universe_name"], ENT_QUOTES, "UTF-8"); ?>
                                                </a>
                                            <?php endforeach; ?>
                                            <?php foreach ($comicChars as $cItem): ?>
                                                <a href="character.php?id=<?php echo (int) $cItem["character_id"]; ?>" class="badge bg-secondary text-decoration-none">
                                                    <?php echo htmlspecialchars($cItem["character_name"], ENT_QUOTES, "UTF-8"); ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <ul class="list-unstyled small text-secondary mt-auto pt-3 mb-0">
                                        <li class="mb-1">
                                            <strong class="text-light">Publication Date:</strong>
                                            <?php echo htmlspecialchars($formattedDate, ENT_QUOTES, "UTF-8"); ?>
                                        </li>
                                        <li class="mb-1">
                                            <strong class="text-light">Writer:</strong>
                                            <?php echo htmlspecialchars($comic["writer"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                        </li>
                                        <li class="mb-1">
                                            <strong class="text-light">Artist:</strong>
                                            <?php echo htmlspecialchars($comic["artist"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                        </li>
                                        <li>
                                            <strong class="text-light">Publisher:</strong>
                                            <?php echo htmlspecialchars($comic["publisher"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                        </li>
                                    </ul>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <section class="content-section" id="artwork-gallery" aria-labelledby="artwork-gallery-title">
                <h2 id="artwork-gallery-title">Spider-Man Artwork</h2>
                <p class="comics-page__note">These images are illustrations from the project collection, not official comic book issues or covers.</p>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1 comics-page__grid">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light comics-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Backgrounds/imge-spider2.jpeg" alt="Spider-Man artwork arranged among colorful comic panels" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man Comic Art</h3>
                                <p class="card-text text-secondary">Explore the artistic world of Spider-Man.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light comics-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/branding/spider-verse-bg.jpg" alt="Spider-Heroes united across the multiverse" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Marvel Universe</h3>
                                <p class="card-text text-secondary">Discover the heroes and characters across the Marvel universe.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light comics-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider6.jpg" alt="A comic-style montage of Spider-Man villains" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man Villains</h3>
                                <p class="card-text text-secondary">Explore the iconic villains of Spider-Man's world.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <?php renderFooter("../", "comics"); ?>
    </div>
</body>
</html>
