<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$isLoggedIn = $authUser !== null;
$userId = $isLoggedIn ? (int) $authUser["id"] : 0;
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = $isLoggedIn ? getCsrfToken() : "";

$movieId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, [
    "options" => ["min_range" => 1],
]);

$movie = null;
$genres = [];
$characters = [];
$isFavMovie = false;

if ($movieId !== false && $movieId !== null) {
    $stmt = $conn->prepare("
        SELECT id, title, release_date, director, cast_members, synopsis, poster, trailer_url, movie_type, duration_minutes
        FROM movies
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $movieId]);
    $movie = $stmt->fetch() ?: null;

    if ($movie !== null) {
        $genresStmt = $conn->prepare("
            SELECT g.name
            FROM movie_genres mg
            INNER JOIN genres g ON g.id = mg.genre_id
            WHERE mg.movie_id = ?
            ORDER BY g.name ASC
        ");
        $genresStmt->execute([(int) $movieId]);
        $genres = $genresStmt->fetchAll(PDO::FETCH_COLUMN);

        $charsStmt = $conn->prepare("
            SELECT c.id, c.name, c.alias, c.image, mc.character_role
            FROM movie_characters mc
            INNER JOIN characters c ON c.id = mc.character_id
            WHERE mc.movie_id = ?
            ORDER BY c.id ASC
        ");
        $charsStmt->execute([(int) $movieId]);
        $characters = $charsStmt->fetchAll();

        if ($isLoggedIn) {
            $favIds = getUserFavoriteIds($conn, $userId, "movie");
            $isFavMovie = isset($favIds[(int) $movie["id"]]);
        }
    }
} else {
    http_response_code(404);
}

if ($movie === null) {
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
    <meta name="description" content="Explore details, cast, genres, and featured characters for Spider-Man movies.">
    <title><?php echo $movie !== null ? htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8") . " | " : "Movie Not Found | "; ?>Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("movies", "../", $authUser); ?>

    <div class="site-shell detail-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <?php if ($movie === null): ?>
                <section class="content-section">
                    <h1>Movie Not Found</h1>
                    <p class="text-secondary mt-3">The requested movie could not be found in the database.</p>
                    <a class="btn btn-primary mt-2" href="movies.php">Back to Movies</a>
                </section>
            <?php else: ?>
                <?php
                $posterPath = resolveSafeAssetPath($movie["poster"] ?? null);
                $releaseDateFormatted = !empty($movie["release_date"]) ? date("F j, Y", strtotime($movie["release_date"])) : "Unknown";
                $movieTypeLabel = ($movie["movie_type"] ?? "") === "animated" ? "Animated Feature" : "Live-Action Feature";
                $trailerUrl = resolveSafeExternalUrl($movie["trailer_url"] ?? null);
                ?>
                <section class="hero detail-page__hero" aria-labelledby="movie-detail-title">
                    <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                    <div class="hero__content">
                        <p class="hero__eyebrow"><?php echo htmlspecialchars($movieTypeLabel, ENT_QUOTES, "UTF-8"); ?></p>
                        <h1 id="movie-detail-title"><?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?></h1>
                        <p class="hero__description"><?php echo htmlspecialchars($movie["synopsis"] ?? "", ENT_QUOTES, "UTF-8"); ?></p>
                        <div class="hero__actions">
                            <a class="btn btn-outline-light" href="movies.php">All Movies</a>
                            <?php if ($trailerUrl !== null): ?>
                                <a class="btn btn-primary" href="<?php echo htmlspecialchars($trailerUrl, ENT_QUOTES, "UTF-8"); ?>" target="_blank" rel="noopener noreferrer">Watch Trailer</a>
                            <?php endif; ?>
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
                                <?php if ($posterPath !== null): ?>
                                    <img
                                        class="detail-page__poster-img"
                                        src="../<?php echo htmlspecialchars($posterPath, ENT_QUOTES, "UTF-8"); ?>"
                                        alt="<?php echo htmlspecialchars($movie["title"] . " poster", ENT_QUOTES, "UTF-8"); ?>"
                                    >
                                <?php else: ?>
                                    <div class="search-page__media-placeholder">
                                        <strong><?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="mt-3">
                                <?php if ($isLoggedIn): ?>
                                    <form method="post" action="favorite_action.php">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="item_type" value="movie">
                                        <input type="hidden" name="item_id" value="<?php echo (int) $movie["id"]; ?>">
                                        <input type="hidden" name="action" value="<?php echo $isFavMovie ? "remove" : "add"; ?>">
                                        <input type="hidden" name="return_to" value="movie.php?id=<?php echo (int) $movie["id"]; ?>">
                                        <?php if ($isFavMovie): ?>
                                            <button type="submit" class="btn btn-danger w-100">Remove from Favorites</button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-outline-light w-100">Add to Favorites</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <a href="../auth/login.php?redirect=<?php echo urlencode("../pages/movie.php?id=" . (int) $movie["id"]); ?>" class="btn btn-outline-light w-100">
                                        Login to Favorite
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-8">
                            <article class="card bg-dark border-secondary text-light profile-page__card">
                                <div class="card-body p-4">
                                    <h2 class="h4 mb-3">Film Details</h2>
                                    <ul class="list-unstyled text-secondary mb-4">
                                        <li class="mb-2"><strong class="text-light">Release Date:</strong> <?php echo htmlspecialchars($releaseDateFormatted, ENT_QUOTES, "UTF-8"); ?></li>
                                        <li class="mb-2"><strong class="text-light">Director:</strong> <?php echo htmlspecialchars($movie["director"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?></li>
                                        <?php if (!empty($movie["duration_minutes"])): ?>
                                            <li class="mb-2"><strong class="text-light">Runtime:</strong> <?php echo (int) $movie["duration_minutes"]; ?> minutes</li>
                                        <?php endif; ?>
                                        <li class="mb-2"><strong class="text-light">Cast:</strong> <?php echo htmlspecialchars($movie["cast_members"] ?? "Unavailable", ENT_QUOTES, "UTF-8"); ?></li>
                                    </ul>

                                    <?php if (!empty($genres)): ?>
                                        <h3 class="h6 text-light mb-2">Genres</h3>
                                        <div class="d-flex flex-wrap gap-2 mb-4">
                                            <?php foreach ($genres as $genreName): ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($genreName, ENT_QUOTES, "UTF-8"); ?></span>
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

        <?php renderFooter("../", "movies"); ?>
    </div>
</body>
</html>
