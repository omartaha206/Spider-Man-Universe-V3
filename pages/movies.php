<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$isLoggedIn = $authUser !== null;
$userId = $isLoggedIn ? (int) $authUser["id"] : 0;
$activeTheme = getActiveUserTheme($conn, $authUser);
$csrfToken = $isLoggedIn ? getCsrfToken() : "";
$favoriteMovieIds = $isLoggedIn ? getUserFavoriteIds($conn, $userId, "movie") : [];

$flash = $_SESSION["favorite_flash"] ?? null;
unset($_SESSION["favorite_flash"]);

$liveActionQuery = $conn->prepare("
    SELECT id, title, release_date, director, duration_minutes, poster
    FROM movies
    WHERE movie_type = :movie_type
    ORDER BY release_date ASC
");

$liveActionQuery->execute([
    "movie_type" => "live_action"
]);

$liveActionMovies = $liveActionQuery->fetchAll();


$animatedQuery = $conn->prepare("
    SELECT id, title, release_date, director, duration_minutes, poster
    FROM movies
    WHERE movie_type = :movie_type
    ORDER BY release_date ASC
");

$animatedQuery->execute([
    "movie_type" => "animated"
]);

$animatedMovies = $animatedQuery->fetchAll();

// Fetch genre tags per movie from movie_genres + genres.
$genresStmt = $conn->prepare("
    SELECT mg.movie_id, g.name
    FROM movie_genres mg
    INNER JOIN genres g ON g.id = mg.genre_id
    ORDER BY g.name ASC
");
$genresStmt->execute();
$genresByMovie = [];
foreach ($genresStmt->fetchAll() as $row) {
    $genresByMovie[(int) $row["movie_id"]][] = $row["name"];
}

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore Spider-Man's live-action and animated movie adventures.">
    <title>Spider-Man Movies | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>

    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("movies", "../", $authUser); ?>

    <div class="site-shell movies-page">

        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">

            <section class="hero movies-page__hero" aria-labelledby="movies-hero-title">

                <img
                    class="hero__background"
                    src="../assets/images/Backgrounds/imge-spider3.jpg"
                    alt=""
                    aria-hidden="true"
                >

                <div class="hero__content">

                    <p class="hero__eyebrow">Live action and animation</p>

                    <h1 id="movies-hero-title">SPIDER-MAN MOVIES</h1>

                    <p class="hero__description">
                        Swing through Peter Parker's live-action adventures and Miles Morales's animated journeys across the Spider-Verse.
                    </p>

                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#live-action-movies">
                            Live-Action Films
                        </a>

                        <a class="btn btn-outline-light" href="#animated-movies">
                            Animated Films
                        </a>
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

            <section class="content-section" id="movies-spotlight" aria-labelledby="movies-spotlight-title">
                <h2 id="movies-spotlight-title">Movies Spotlight</h2>
                <div class="video-spotlight card bg-dark border-secondary text-light mt-3">
                    <div class="ratio ratio-16x9">
                        <video class="video-feature-card__media" controls preload="metadata" playsinline poster="../assets/images/Backgrounds/imge-spider3.jpg" aria-label="Movies spotlight video with independent audio controls">
                            <source src="../assets/vido/movies-spotlight.mp4" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                    </div>
                </div>
            </section>

            <section
                class="content-section movies-page__section"
                id="live-action-movies"
                aria-labelledby="live-action-title"
            >

                <h2 id="live-action-title">Live-Action Movies</h2>

                <?php if (empty($liveActionMovies)): ?>
                    <p class="text-secondary mt-3">No live-action movies found in the database.</p>
                <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1 movies-page__grid">

                    <?php foreach ($liveActionMovies as $movie): ?>
                        <?php
                        $posterPath = resolveSafeAssetPath($movie['poster'] ?? null);
                        $movieGenres = $genresByMovie[(int) $movie['id']] ?? [];
                        ?>

                        <div class="col">

                            <article class="card h-100 bg-dark border-secondary text-light movies-page__card">

                                <?php if ($posterPath !== null): ?>
                                    <img
                                        class="card-img-top"
                                        src="../<?php echo htmlspecialchars($posterPath, ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="<?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?> poster"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                <?php endif; ?>

                                <div class="card-body">

                                    <h3 class="card-title h5">
                                        <a href="movie.php?id=<?php echo (int) $movie['id']; ?>" class="text-light text-decoration-none">
                                            <?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </h3>

                                    <p class="card-text text-secondary">
                                        <?php echo !empty($movie['release_date']) ? date("Y", strtotime($movie['release_date'])) : 'Unknown'; ?>
                                        <?php if (!empty($movie['duration_minutes'])): ?>
                                            &middot; <?php echo (int) $movie['duration_minutes']; ?> min
                                        <?php endif; ?>
                                    </p>

                                    <?php if (!empty($movie['director'])): ?>
                                        <p class="small text-secondary mt-2 mb-1">
                                            Director: <?php echo htmlspecialchars($movie['director'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    <?php endif; ?>

                                    <?php if (!empty($movieGenres)): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <?php foreach (array_slice($movieGenres, 0, 3) as $gName): ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($gName, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php $isFavMovie = isset($favoriteMovieIds[(int) $movie["id"]]); ?>
                                    <?php if ($isLoggedIn): ?>
                                        <form method="post" action="favorite_action.php" class="mt-3">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="item_type" value="movie">
                                            <input type="hidden" name="item_id" value="<?php echo (int) $movie["id"]; ?>">
                                            <input type="hidden" name="action" value="<?php echo $isFavMovie ? "remove" : "add"; ?>">
                                            <input type="hidden" name="return_to" value="movies.php#live-action-movies">
                                            <?php if ($isFavMovie): ?>
                                                <div class="mb-2">
                                                    <span class="badge bg-danger">Favorited</span>
                                                </div>
                                                <button type="submit" class="btn btn-danger btn-sm w-100">Remove from Favorites</button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-outline-light btn-sm w-100">Add to Favorites</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <a href="../auth/login.php?redirect=<?php echo urlencode("../pages/movies.php#live-action-movies"); ?>" class="btn btn-outline-light btn-sm w-100 mt-3">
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

            <section
                class="content-section movies-page__section movies-page__animated"
                id="animated-movies"
                aria-labelledby="animated-title"
            >

                <h2 id="animated-title">Animated Movies</h2>

                <?php if (empty($animatedMovies)): ?>
                    <p class="text-secondary mt-3">No animated movies found in the database.</p>
                <?php else: ?>
                <div class="row row-cols-1 row-cols-lg-2 g-4 mt-1 movies-page__grid">

                    <?php foreach ($animatedMovies as $movie): ?>
                        <?php
                        $posterPath = resolveSafeAssetPath($movie['poster'] ?? null);
                        $movieGenres = $genresByMovie[(int) $movie['id']] ?? [];
                        ?>

                        <div class="col">

                            <article class="card h-100 bg-dark border-secondary text-light movies-page__card">

                                <?php if ($posterPath !== null): ?>
                                    <div class="ratio ratio-16x9">

                                        <img
                                            class="card-img-top object-fit-cover"
                                            src="../<?php echo htmlspecialchars($posterPath, ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="<?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?> poster"
                                            loading="lazy"
                                            decoding="async"
                                        >

                                    </div>
                                <?php endif; ?>

                                <div class="card-body d-flex flex-column">

                                    <h3 class="card-title h5">
                                        <a href="movie.php?id=<?php echo (int) $movie['id']; ?>" class="text-light text-decoration-none">
                                            <?php echo htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </h3>

                                    <p class="card-text text-secondary">
                                        <?php echo !empty($movie['release_date']) ? date("Y", strtotime($movie['release_date'])) : 'Unknown'; ?>
                                        <?php if (!empty($movie['duration_minutes'])): ?>
                                            &middot; <?php echo (int) $movie['duration_minutes']; ?> min
                                        <?php endif; ?>
                                    </p>

                                    <?php if (!empty($movie['director'])): ?>
                                        <p class="small text-secondary mt-2 mb-1">
                                            Director: <?php echo htmlspecialchars($movie['director'], ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    <?php endif; ?>

                                    <?php if (!empty($movieGenres)): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <?php foreach (array_slice($movieGenres, 0, 3) as $gName): ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($gName, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php $isFavAnimated = isset($favoriteMovieIds[(int) $movie["id"]]); ?>
                                    <?php if ($isLoggedIn): ?>
                                        <form method="post" action="favorite_action.php" class="mt-3">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="item_type" value="movie">
                                            <input type="hidden" name="item_id" value="<?php echo (int) $movie["id"]; ?>">
                                            <input type="hidden" name="action" value="<?php echo $isFavAnimated ? "remove" : "add"; ?>">
                                            <input type="hidden" name="return_to" value="movies.php#animated-movies">
                                            <?php if ($isFavAnimated): ?>
                                                <div class="mb-2">
                                                    <span class="badge bg-danger">Favorited</span>
                                                </div>
                                                <button type="submit" class="btn btn-danger btn-sm w-100">Remove from Favorites</button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-outline-light btn-sm w-100">Add to Favorites</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <a href="../auth/login.php?redirect=<?php echo urlencode("../pages/movies.php#animated-movies"); ?>" class="btn btn-outline-light btn-sm w-100 mt-3">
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

        <?php renderFooter("../", "movies"); ?>

    </div>

</body>
</html>