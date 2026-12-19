<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$isLoggedIn = $authUser !== null;
$userId = $isLoggedIn ? (int) $authUser["id"] : 0;
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = $isLoggedIn ? getCsrfToken() : "";

$charId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);

$character = null;
$universes = [];
$movies = [];
$comics = [];
$charTheme = null;
$isFavChar = false;

if ($charId !== false && $charId !== null) {
    $stmt = $conn->prepare("
        SELECT id, name, real_name, alias, description, image, character_type
        FROM characters
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $charId]);
    $character = $stmt->fetch() ?: null;

    if ($character !== null) {
        $uniStmt = $conn->prepare("
            SELECT u.id, u.name, u.universe_code
            FROM character_universes cu
            INNER JOIN universes u ON u.id = cu.universe_id
            WHERE cu.character_id = ?
            ORDER BY u.id ASC
        ");
        $uniStmt->execute([(int) $charId]);
        $universes = $uniStmt->fetchAll();

        $movStmt = $conn->prepare("
            SELECT m.id, m.title, m.release_date, mc.character_role
            FROM movie_characters mc
            INNER JOIN movies m ON m.id = mc.movie_id
            WHERE mc.character_id = ?
            ORDER BY m.release_date ASC
        ");
        $movStmt->execute([(int) $charId]);
        $movies = $movStmt->fetchAll();

        $comStmt = $conn->prepare("
            SELECT c.id, c.title, c.issue_number, c.publication_date, cc.character_role
            FROM comic_characters cc
            INNER JOIN comics c ON c.id = cc.comic_id
            WHERE cc.character_id = ?
            ORDER BY c.publication_date ASC
        ");
        $comStmt->execute([(int) $charId]);
        $comics = $comStmt->fetchAll();

        $themeStmt = $conn->prepare("
            SELECT theme_name, primary_color, secondary_color, accent_color
            FROM themes
            WHERE character_id = ?
            LIMIT 1
        ");
        $themeStmt->execute([(int) $charId]);
        $charTheme = $themeStmt->fetch() ?: null;

        if ($isLoggedIn) {
            $favIds = getUserFavoriteIds($conn, $userId, "character");
            $isFavChar = isset($favIds[(int) $character["id"]]);
        }
    }
} else {
    http_response_code(404);
}

if ($character === null) {
    http_response_code(404);
}

$flash = $_SESSION["favorite_flash"] ?? null;
unset($_SESSION["favorite_flash"]);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore character profile, universes, movie appearances, and comic issues.">
    <title><?php echo $character !== null ? htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8") . " | " : "Character Not Found | "; ?>Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("characters", "../", $authUser); ?>

    <div class="site-shell detail-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <?php if ($character === null): ?>
                <section class="content-section">
                    <h1>Character Not Found</h1>
                    <p class="text-secondary mt-3">The requested character could not be found in the database.</p>
                    <a class="btn btn-primary mt-2" href="characters.php">Back to Characters</a>
                </section>
            <?php else: ?>
                <?php $imgPath = resolveSafeAssetPath($character["image"] ?? null); ?>
                <section class="hero detail-page__hero" aria-labelledby="character-detail-title">
                    <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                    <div class="hero__content">
                        <p class="hero__eyebrow"><?php echo htmlspecialchars(ucfirst($character["character_type"] ?? "Character"), ENT_QUOTES, "UTF-8"); ?></p>
                        <h1 id="character-detail-title"><?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?></h1>
                        <p class="hero__description"><?php echo htmlspecialchars($character["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
                        <div class="hero__actions">
                            <a class="btn btn-outline-light" href="characters.php">All Characters</a>
                            <a class="btn btn-primary" href="universes.php">Explore Universes</a>
                        </div>
                    </div>
                </section>

                <?php if (is_array($flash) && !empty($flash["message"])): ?>
                    <section class="content-section py-3">
                        <div class="alert alert-<?php echo htmlspecialchars($flash["type"] ?? "info", ENT_QUOTES, "UTF-8"); ?> mb-0" role="status">
                            <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="content-section">
                    <div class="row g-4 align-items-start">
                        <div class="col-12 col-md-4">
                            <div class="detail-page__poster-frame">
                                <?php if ($imgPath !== null): ?>
                                    <img
                                        class="detail-page__poster-img"
                                        src="../<?php echo htmlspecialchars($imgPath, ENT_QUOTES, "UTF-8"); ?>"
                                        alt="<?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?>"
                                    >
                                <?php else: ?>
                                    <div class="search-page__media-placeholder">
                                        <strong><?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <?php if ($isLoggedIn): ?>
                                    <form method="post" action="favorite_action.php">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="item_type" value="character">
                                        <input type="hidden" name="item_id" value="<?php echo (int) $character["id"]; ?>">
                                        <input type="hidden" name="action" value="<?php echo $isFavChar ? "remove" : "add"; ?>">
                                        <input type="hidden" name="return_to" value="character.php?id=<?php echo (int) $character["id"]; ?>">
                                        <?php if ($isFavChar): ?>
                                            <button type="submit" class="btn btn-danger w-100">Remove from Favorites</button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-outline-light w-100">Add to Favorites</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <a href="../auth/login.php?redirect=<?php echo urlencode("../pages/character.php?id=" . (int) $character["id"]); ?>" class="btn btn-outline-light w-100">
                                        Login to Favorite
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-8">
                            <article class="card bg-dark border-secondary text-light profile-page__card">
                                <div class="card-body p-4">
                                    <h2 class="h4 mb-3">Character Dossier</h2>
                                    <ul class="list-unstyled text-secondary mb-4">
                                        <li class="mb-2"><strong class="text-light">Real Name:</strong> <?php echo htmlspecialchars($character["real_name"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Alias:</strong> <?php echo htmlspecialchars($character["alias"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Role Type:</strong> <?php echo htmlspecialchars(ucfirst($character["character_type"] ?? "Unknown"), ENT_QUOTES, "UTF-8"); ?></li>
                                    </ul>

                                    <?php if ($charTheme !== null): ?>
                                        <div class="mb-4">
                                            <h3 class="h6 text-light mb-2">Character Identity Theme: <?php echo htmlspecialchars($charTheme["theme_name"], ENT_QUOTES, "UTF-8"); ?></h3>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($charTheme["primary_color"], "#E62429"), ENT_QUOTES, "UTF-8"); ?>;" title="Primary"></span>
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($charTheme["secondary_color"], "#1677FF"), ENT_QUOTES, "UTF-8"); ?>;" title="Secondary"></span>
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($charTheme["accent_color"], "#FFFFFF"), ENT_QUOTES, "UTF-8"); ?>;" title="Accent"></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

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

                                    <?php if (!empty($movies)): ?>
                                        <h3 class="h6 text-light mb-2">Movie Appearances</h3>
                                        <ul class="list-unstyled text-secondary mb-4">
                                            <?php foreach ($movies as $mov): ?>
                                                <li class="mb-1">
                                                    <a href="movie.php?id=<?php echo (int) $mov["id"]; ?>" class="text-light text-decoration-none">
                                                        <?php echo htmlspecialchars($mov["title"], ENT_QUOTES, "UTF-8"); ?>
                                                    </a>
                                                    (<?php echo !empty($mov["release_date"]) ? date("Y", strtotime($mov["release_date"])) : "Unknown"; ?>)
                                                    <?php if (!empty($mov["character_role"])): ?>
                                                        &mdash; <?php echo htmlspecialchars($mov["character_role"], ENT_QUOTES, "UTF-8"); ?>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>

                                    <?php if (!empty($comics)): ?>
                                        <h3 class="h6 text-light mb-2">Comic Issue Appearances</h3>
                                        <ul class="list-unstyled text-secondary mb-0">
                                            <?php foreach ($comics as $com): ?>
                                                <li class="mb-1">
                                                    <a href="comic.php?id=<?php echo (int) $com["id"]; ?>" class="text-light text-decoration-none">
                                                        <?php echo htmlspecialchars($com["title"] . (!empty($com["issue_number"]) ? " " . $com["issue_number"] : ""), ENT_QUOTES, "UTF-8"); ?>
                                                    </a>
                                                    <?php if (!empty($com["character_role"])): ?>
                                                        &mdash; <?php echo htmlspecialchars($com["character_role"], ENT_QUOTES, "UTF-8"); ?>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>

        <?php renderFooter("../", "characters"); ?>
    </div>
</body>
</html>
