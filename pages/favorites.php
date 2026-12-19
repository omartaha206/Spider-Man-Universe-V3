<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
if ($authUser === null) {
    header("Location: ../auth/login.php?redirect=" . urlencode("../pages/favorites.php"));
    exit;
}

$userId = (int) $authUser["id"];
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = getCsrfToken();

$flash = $_SESSION["favorite_flash"] ?? null;
unset($_SESSION["favorite_flash"]);

$favoriteMoviesStmt = $conn->prepare("
    SELECT
        m.id,
        m.title,
        m.release_date,
        m.director,
        m.poster,
        m.movie_type
    FROM user_favorite_movies ufm
    INNER JOIN movies m ON m.id = ufm.movie_id
    WHERE ufm.user_id = ?
    ORDER BY ufm.created_at DESC, m.release_date ASC
");
$favoriteMoviesStmt->execute([$userId]);
$favoriteMovies = $favoriteMoviesStmt->fetchAll();

$favoriteCharactersStmt = $conn->prepare("
    SELECT
        c.id,
        c.name,
        c.real_name,
        c.alias,
        c.description,
        c.image,
        c.character_type
    FROM user_favorite_characters ufc
    INNER JOIN characters c ON c.id = ufc.character_id
    WHERE ufc.user_id = ?
    ORDER BY ufc.created_at DESC, c.id ASC
");
$favoriteCharactersStmt->execute([$userId]);
$favoriteCharacters = $favoriteCharactersStmt->fetchAll();

$hasAnyFavorites = !empty($favoriteMovies) || !empty($favoriteCharacters);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="View and manage your favorite Spider-Man movies and characters.">
    <title>My Favorites | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("favorites", "../", $authUser); ?>

    <div class="site-shell favorites-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero favorites-page__hero" aria-labelledby="favorites-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider2.jpeg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Your personal collection</p>
                    <h1 id="favorites-hero-title">MY FAVORITES</h1>
                    <p class="hero__description">
                        <?php echo count($favoriteMovies); ?> favorite movie<?php echo count($favoriteMovies) === 1 ? "" : "s"; ?>
                        and <?php echo count($favoriteCharacters); ?> favorite character<?php echo count($favoriteCharacters) === 1 ? "" : "s"; ?>
                        saved to your Spider-Man Universe profile.
                    </p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="movies.php">Browse Movies</a>
                        <a class="btn btn-outline-light" href="characters.php">Discover Characters</a>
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

            <?php if (!$hasAnyFavorites): ?>
                <section class="content-section" id="favorites-empty" aria-labelledby="favorites-empty-title">
                    <h2 id="favorites-empty-title">No Favorites Yet</h2>
                    <div class="card bg-dark border-secondary text-light mt-4 search-page__status">
                        <div class="card-body">
                            <p class="text-secondary mb-3">You have not saved any favorite movies or characters yet. Explore the universe and add the stories and heroes you love.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-primary btn-sm" href="movies.php">Explore Movies</a>
                                <a class="btn btn-outline-light btn-sm" href="characters.php">Explore Characters</a>
                            </div>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="content-section" id="favorite-movies" aria-labelledby="favorite-movies-title">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 id="favorite-movies-title">Favorite Movies (<?php echo count($favoriteMovies); ?>)</h2>
                        <a class="btn btn-outline-light btn-sm" href="movies.php">Add More Movies</a>
                    </div>

                    <?php if (empty($favoriteMovies)): ?>
                        <p class="text-secondary mt-3 mb-0">No favorite movies saved yet.</p>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">
                            <?php foreach ($favoriteMovies as $movie): ?>
                                <?php
                                $posterRel = ltrim(trim((string) ($movie["poster"] ?? "")), "/\\");
                                $hasPoster = $posterRel !== "" && is_file(__DIR__ . "/../" . $posterRel);
                                $releaseDate = $movie["release_date"] ?? "";
                                $releaseYear = $releaseDate !== "" ? date("Y", strtotime($releaseDate)) : "Unknown";
                                $movieTypeLabel = ($movie["movie_type"] ?? "") === "animated" ? "Animated" : "Live Action";
                                ?>
                                <div class="col">
                                    <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                        <div class="search-page__media-frame">
                                            <?php if ($hasPoster): ?>
                                                <img
                                                    class="card-img-top search-page__media-img"
                                                    src="../<?php echo htmlspecialchars($posterRel, ENT_QUOTES, "UTF-8"); ?>"
                                                    alt="<?php echo htmlspecialchars($movie["title"] . " poster", ENT_QUOTES, "UTF-8"); ?>"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            <?php else: ?>
                                                <div class="search-page__media-placeholder">
                                                    <strong><?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                <h3 class="card-title h5 mb-0">
                                                    <?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?>
                                                </h3>
                                                <span class="badge bg-secondary flex-shrink-0">
                                                    <?php echo htmlspecialchars($movieTypeLabel, ENT_QUOTES, "UTF-8"); ?>
                                                </span>
                                            </div>

                                            <p class="card-text text-secondary mt-2 mb-1">
                                                <?php echo htmlspecialchars($releaseYear, ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <?php if (!empty($movie["director"])): ?>
                                                <p class="card-text text-secondary small mb-3">
                                                    Director: <?php echo htmlspecialchars($movie["director"], ENT_QUOTES, "UTF-8"); ?>
                                                </p>
                                            <?php endif; ?>

                                            <form method="post" action="favorite_action.php" class="mt-auto">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                                <input type="hidden" name="item_type" value="movie">
                                                <input type="hidden" name="item_id" value="<?php echo (int) $movie["id"]; ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="return_to" value="favorites.php#favorite-movies">
                                                <button type="submit" class="btn btn-danger btn-sm w-100">
                                                    Remove from Favorites
                                                </button>
                                            </form>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="content-section" id="favorite-characters" aria-labelledby="favorite-characters-title">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 id="favorite-characters-title">Favorite Characters (<?php echo count($favoriteCharacters); ?>)</h2>
                        <a class="btn btn-outline-light btn-sm" href="characters.php">Add More Characters</a>
                    </div>

                    <?php if (empty($favoriteCharacters)): ?>
                        <p class="text-secondary mt-3 mb-0">No favorite characters saved yet.</p>
                    <?php else: ?>
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">
                            <?php foreach ($favoriteCharacters as $character): ?>
                                <?php
                                $imageRel = ltrim(trim((string) ($character["image"] ?? "")), "/\\");
                                $hasImage = $imageRel !== "" && is_file(__DIR__ . "/../" . $imageRel);
                                ?>
                                <div class="col">
                                    <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                        <div class="search-page__media-frame">
                                            <?php if ($hasImage): ?>
                                                <img
                                                    class="card-img-top search-page__media-img"
                                                    src="../<?php echo htmlspecialchars($imageRel, ENT_QUOTES, "UTF-8"); ?>"
                                                    alt="<?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?>"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            <?php else: ?>
                                                <div class="search-page__media-placeholder">
                                                    <strong><?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?></strong>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="card-body d-flex flex-column">
                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                <h3 class="card-title h5 mb-0">
                                                    <?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?>
                                                </h3>
                                                <span class="badge bg-secondary flex-shrink-0">
                                                    <?php echo htmlspecialchars(ucfirst($character["character_type"] ?? "Unknown"), ENT_QUOTES, "UTF-8"); ?>
                                                </span>
                                            </div>

                                            <p class="card-text text-secondary small mt-2 mb-1">
                                                Real Name: <?php echo htmlspecialchars($character["real_name"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <p class="card-text text-secondary small mb-3">
                                                Alias: <?php echo htmlspecialchars($character["alias"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <form method="post" action="favorite_action.php" class="mt-auto">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                                <input type="hidden" name="item_type" value="character">
                                                <input type="hidden" name="item_id" value="<?php echo (int) $character["id"]; ?>">
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="return_to" value="favorites.php#favorite-characters">
                                                <button type="submit" class="btn btn-danger btn-sm w-100">
                                                    Remove from Favorites
                                                </button>
                                            </form>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>

        <?php renderFooter("../", "favorites"); ?>
    </div>
</body>
</html>
