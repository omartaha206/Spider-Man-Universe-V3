
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$isLoggedIn = $authUser !== null;
$userId = $isLoggedIn ? (int) $authUser["id"] : 0;
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = $isLoggedIn ? getCsrfToken() : "";
$favoriteCharacterIds = $isLoggedIn ? getUserFavoriteIds($conn, $userId, "character") : [];

$flash = $_SESSION["favorite_flash"] ?? null;
unset($_SESSION["favorite_flash"]);

$charactersQuery = $conn->prepare("
    SELECT
        id,
        name,
        real_name,
        alias,
        description,
        image,
        character_type
    FROM characters
    ORDER BY id ASC
");

$charactersQuery->execute();

$characters = $charactersQuery->fetchAll();

// Fetch universes linked to each character.
$uniQuery = $conn->prepare("
    SELECT cu.character_id, u.id AS universe_id, u.name AS universe_name
    FROM character_universes cu
    INNER JOIN universes u ON u.id = cu.universe_id
    ORDER BY u.id ASC
");
$uniQuery->execute();
$universesByCharacter = [];
foreach ($uniQuery->fetchAll() as $uRow) {
    $universesByCharacter[(int) $uRow["character_id"]][] = $uRow;
}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Meet the Spider-heroes and the people behind their masks across the Spider-Man Universe.">
    <title>Characters | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("characters", "../", $authUser); ?>

    <div class="site-shell characters-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero characters-page__hero" aria-labelledby="characters-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Every mask has a story</p>
                    <h1 id="characters-hero-title">MEET THE SPIDER-HEROES</h1>
                    <p class="hero__description">From Peter Parker to Miles Morales and Gwen Stacy, meet the heroes whose courage shapes the Spider-Man Universe.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#characters">Meet the Characters</a>
<a class="btn btn-outline-light" href="movies.php">Explore the Movies</a>                    </div>
                </div>
            </section>

            <?php if (is_array($flash) && !empty($flash["message"])): ?>
                <section class="content-section py-3">
                    <div class="alert alert-<?php echo htmlspecialchars($flash["type"] ?? "info", ENT_QUOTES, "UTF-8"); ?> mb-0" role="status">
                        <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="content-section" id="characters" aria-labelledby="character-roster-title">

    <h2 id="character-roster-title">Our Characters</h2>

    <?php if (empty($characters)): ?>
        <p class="text-secondary mt-3">No characters found in the database.</p>
    <?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">

        <?php foreach ($characters as $character): ?>
            <?php
            $charImgPath = resolveSafeAssetPath($character['image'] ?? null);
            $charUniverses = $universesByCharacter[(int) $character['id']] ?? [];
            ?>

            <div class="col">

                <article class="card h-100 bg-dark border-secondary text-light">

                    <?php if ($charImgPath !== null): ?>

                        <img
                            class="card-img-top object-fit-cover"
                            src="../<?php echo htmlspecialchars($charImgPath, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($character['name'], ENT_QUOTES, 'UTF-8'); ?>"
                            loading="lazy"
                            decoding="async"
                        >

                    <?php endif; ?>

                    <div class="card-body d-flex flex-column">

                        <h3 class="card-title h5">
                            <a href="character.php?id=<?php echo (int) $character['id']; ?>" class="text-light text-decoration-none">
                                <?php echo htmlspecialchars($character['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </h3>

                        <p class="character-page__description text-secondary mb-2">
                            <?php echo htmlspecialchars($character['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p class="card-text text-secondary">
                            Real Name:
                            <?php echo htmlspecialchars($character['real_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p class="card-text text-secondary">
                            Alias:
                            <?php echo htmlspecialchars($character['alias'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                            <span class="badge bg-secondary">
                                <?php echo htmlspecialchars(ucfirst($character['character_type'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <?php foreach ($charUniverses as $uni): ?>
                                <a href="universes.php#universe-<?php echo (int) $uni['universe_id']; ?>" class="badge bg-primary text-decoration-none">
                                    <?php echo htmlspecialchars($uni['universe_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            <?php endforeach; ?>
                            <?php $isFavChar = isset($favoriteCharacterIds[(int) $character['id']]); ?>
                            <?php if ($isFavChar): ?>
                                <span class="badge bg-danger">Favorited</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($isLoggedIn): ?>
                            <form method="post" action="favorite_action.php" class="mt-3">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="item_type" value="character">
                                <input type="hidden" name="item_id" value="<?php echo (int) $character['id']; ?>">
                                <input type="hidden" name="action" value="<?php echo $isFavChar ? 'remove' : 'add'; ?>">
                                <input type="hidden" name="return_to" value="characters.php#characters">
                                <?php if ($isFavChar): ?>
                                    <button type="submit" class="btn btn-danger btn-sm w-100">Remove from Favorites</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-outline-light btn-sm w-100">Add to Favorites</button>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>
                            <a href="../auth/login.php?redirect=<?php echo urlencode('../pages/characters.php#characters'); ?>" class="btn btn-outline-light btn-sm w-100 mt-3">
                                Add to Favorites
                            </a>
                        <?php endif; ?>

                    </div>

                </article>

            </div>

        <?php endforeach; ?>

    </div>
    <?php endif; ?>

</section>
        </main>

        <?php renderFooter("../", "characters"); ?>
    </div>
</body>
</html>
