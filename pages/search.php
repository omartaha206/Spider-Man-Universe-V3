<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

$searchQuery = mb_substr(trim((string) ($_GET["q"] ?? "")), 0, 120);
$movies = [];
$characters = [];
$comics = [];

if ($searchQuery !== "") {
    // Escape SQL LIKE wildcards while using ! as the explicit ESCAPE character.
    $escapedLike = str_replace(["!", "%", "_"], ["!!", "!%", "!_"], $searchQuery);
    $likeParam = "%" . $escapedLike . "%";

    $moviesStmt = $conn->prepare("
        SELECT
            id,
            title,
            release_date,
            director,
            cast_members,
            synopsis,
            poster,
            movie_type
        FROM movies
        WHERE title LIKE ? ESCAPE '!'
           OR synopsis LIKE ? ESCAPE '!'
           OR director LIKE ? ESCAPE '!'
           OR cast_members LIKE ? ESCAPE '!'
        ORDER BY release_date ASC
    ");
    $moviesStmt->execute([$likeParam, $likeParam, $likeParam, $likeParam]);
    $movies = $moviesStmt->fetchAll();

    $charactersStmt = $conn->prepare("
        SELECT
            id,
            name,
            real_name,
            alias,
            description,
            image,
            character_type
        FROM characters
        WHERE name LIKE ? ESCAPE '!'
           OR real_name LIKE ? ESCAPE '!'
           OR alias LIKE ? ESCAPE '!'
           OR description LIKE ? ESCAPE '!'
        ORDER BY id ASC
    ");
    $charactersStmt->execute([$likeParam, $likeParam, $likeParam, $likeParam]);
    $characters = $charactersStmt->fetchAll();

    $comicsStmt = $conn->prepare("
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
        WHERE title LIKE ? ESCAPE '!'
           OR issue_number LIKE ? ESCAPE '!'
           OR writer LIKE ? ESCAPE '!'
           OR artist LIKE ? ESCAPE '!'
           OR publisher LIKE ? ESCAPE '!'
           OR description LIKE ? ESCAPE '!'
        ORDER BY publication_date ASC
    ");
    $comicsStmt->execute([
        $likeParam,
        $likeParam,
        $likeParam,
        $likeParam,
        $likeParam,
        $likeParam,
    ]);
    $comics = $comicsStmt->fetchAll();
}

$totalResults = count($movies) + count($characters) + count($comics);
$escapedQuery = htmlspecialchars($searchQuery, ENT_QUOTES, "UTF-8");

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Search movies, characters, and comics across the Spider-Man Universe.">
    <title><?php echo $searchQuery !== "" ? "Search: " . $escapedQuery . " | " : "Search | "; ?>Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("search", "../", $authUser); ?>

    <div class="site-shell search-page">
        <?php renderTopbar("../", $authUser, $searchQuery, $activeTheme); ?>

        <main id="main-content">
            <section class="hero search-page__hero" aria-labelledby="search-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Global Universe Search</p>
                    <h1 id="search-hero-title">SEARCH THE UNIVERSE</h1>
                    <?php if ($searchQuery === ""): ?>
                        <p class="hero__description">Enter a keyword above to search across Spider-Man movies, characters, and classic comic book issues.</p>
                    <?php elseif ($totalResults === 0): ?>
                        <p class="hero__description">No matches found for &ldquo;<?php echo $escapedQuery; ?>&rdquo;. Try another hero, villain, movie title, director, or comic creator.</p>
                    <?php else: ?>
                        <p class="hero__description">
                            Found <?php echo $totalResults; ?> result<?php echo $totalResults === 1 ? "" : "s"; ?> for &ldquo;<?php echo $escapedQuery; ?>&rdquo;
                            (<?php echo count($movies); ?> movie<?php echo count($movies) === 1 ? "" : "s"; ?>,
                            <?php echo count($characters); ?> character<?php echo count($characters) === 1 ? "" : "s"; ?>,
                            <?php echo count($comics); ?> comic<?php echo count($comics) === 1 ? "" : "s"; ?>).
                        </p>
                    <?php endif; ?>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="movies.php">Browse Movies</a>
                        <a class="btn btn-outline-light" href="characters.php">Browse Characters</a>
                        <a class="btn btn-outline-light" href="comics.php#latest-comics">Browse Comics</a>
                    </div>
                </div>
            </section>

            <?php if ($searchQuery === ""): ?>
                <section class="content-section" aria-labelledby="search-empty-input-title">
                    <h2 id="search-empty-input-title">Enter a Search Keyword</h2>
                    <div class="search-page__status card bg-dark border-secondary text-light mt-4">
                        <div class="card-body">
                            <p class="mb-3 text-secondary">The search field was empty. Use the search bar at the top to search by movie title, director, cast, character name, alias, comic title, writer, or artist.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-outline-light btn-sm" href="search.php?q=Peter+Parker">Try &ldquo;Peter Parker&rdquo;</a>
                                <a class="btn btn-outline-light btn-sm" href="search.php?q=Spider-Verse">Try &ldquo;Spider-Verse&rdquo;</a>
                                <a class="btn btn-outline-light btn-sm" href="search.php?q=Stan+Lee">Try &ldquo;Stan Lee&rdquo;</a>
                            </div>
                        </div>
                    </div>
                </section>
            <?php elseif ($totalResults === 0): ?>
                <section class="content-section" aria-labelledby="search-no-results-title">
                    <h2 id="search-no-results-title">No Results Found</h2>
                    <div class="search-page__status card bg-dark border-secondary text-light mt-4">
                        <div class="card-body">
                            <p class="mb-3 text-secondary">We could not find any movies, characters, or comics matching <strong class="text-light">&ldquo;<?php echo $escapedQuery; ?>&rdquo;</strong>.</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-primary btn-sm" href="movies.php">Explore All Movies</a>
                                <a class="btn btn-outline-light btn-sm" href="characters.php">Explore All Characters</a>
                                <a class="btn btn-outline-light btn-sm" href="comics.php#latest-comics">Explore Comics</a>
                            </div>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <?php if (!empty($movies)): ?>
                    <section class="content-section" id="search-movies" aria-labelledby="search-movies-title">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 id="search-movies-title">Movies (<?php echo count($movies); ?>)</h2>
                            <a class="btn btn-outline-light btn-sm" href="movies.php">All Movies</a>
                        </div>

                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                            <?php foreach ($movies as $movie): ?>
                                <?php
                                $posterPath = resolveSafeAssetPath($movie["poster"] ?? null);
                                $releaseDate = $movie["release_date"] ?? "";
                                $releaseYear = $releaseDate !== "" ? date("Y", strtotime($releaseDate)) : "Unknown";
                                $movieTypeLabel = ($movie["movie_type"] ?? "") === "animated" ? "Animated" : "Live Action";
                                $movieDetailHref = "movie.php?id=" . (int) $movie["id"];
                                ?>
                                <div class="col">
                                    <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                        <div class="search-page__media-frame">
                                            <?php if ($posterPath !== null): ?>
                                                <img
                                                    class="card-img-top search-page__media-img"
                                                    src="../<?php echo htmlspecialchars($posterPath, ENT_QUOTES, "UTF-8"); ?>"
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
                                                    <a href="<?php echo $movieDetailHref; ?>" class="text-light text-decoration-none">
                                                        <?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?>
                                                    </a>
                                                </h3>
                                                <span class="badge bg-secondary flex-shrink-0">
                                                    <?php echo htmlspecialchars($movieTypeLabel, ENT_QUOTES, "UTF-8"); ?>
                                                </span>
                                            </div>

                                            <p class="card-text text-secondary mt-2">
                                                <?php echo htmlspecialchars($movie["synopsis"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <ul class="list-unstyled small text-secondary mt-auto pt-2 mb-3">
                                                <li class="mb-1">
                                                    <strong class="text-light">Release Year:</strong>
                                                    <?php echo htmlspecialchars($releaseYear, ENT_QUOTES, "UTF-8"); ?>
                                                </li>
                                                <?php if (!empty($movie["director"])): ?>
                                                    <li>
                                                        <strong class="text-light">Director:</strong>
                                                        <?php echo htmlspecialchars($movie["director"], ENT_QUOTES, "UTF-8"); ?>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>

                                            <a class="btn btn-outline-light btn-sm align-self-start" href="<?php echo $movieDetailHref; ?>">View Movie Details</a>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($characters)): ?>
                    <section class="content-section" id="search-characters" aria-labelledby="search-characters-title">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 id="search-characters-title">Characters (<?php echo count($characters); ?>)</h2>
                            <a class="btn btn-outline-light btn-sm" href="characters.php">All Characters</a>
                        </div>

                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                            <?php foreach ($characters as $character): ?>
                                <?php
                                $charImagePath = resolveSafeAssetPath($character["image"] ?? null);
                                $charDetailHref = "character.php?id=" . (int) $character["id"];
                                ?>
                                <div class="col">
                                    <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                        <div class="search-page__media-frame">
                                            <?php if ($charImagePath !== null): ?>
                                                <img
                                                    class="card-img-top search-page__media-img"
                                                    src="../<?php echo htmlspecialchars($charImagePath, ENT_QUOTES, "UTF-8"); ?>"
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
                                                    <a href="<?php echo $charDetailHref; ?>" class="text-light text-decoration-none">
                                                        <?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?>
                                                    </a>
                                                </h3>
                                                <span class="badge bg-secondary flex-shrink-0">
                                                    <?php echo htmlspecialchars(ucfirst($character["character_type"] ?? "Unknown"), ENT_QUOTES, "UTF-8"); ?>
                                                </span>
                                            </div>

                                            <p class="card-text text-secondary mt-2">
                                                <?php echo htmlspecialchars($character["description"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <ul class="list-unstyled small text-secondary mt-auto pt-2 mb-3">
                                                <li class="mb-1">
                                                    <strong class="text-light">Real Name:</strong>
                                                    <?php echo htmlspecialchars($character["real_name"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                                </li>
                                                <li>
                                                    <strong class="text-light">Alias:</strong>
                                                    <?php echo htmlspecialchars($character["alias"] ?? "Unknown", ENT_QUOTES, "UTF-8"); ?>
                                                </li>
                                            </ul>

                                            <a class="btn btn-outline-light btn-sm align-self-start" href="<?php echo $charDetailHref; ?>">View Character Details</a>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($comics)): ?>
                    <section class="content-section" id="search-comics" aria-labelledby="search-comics-title">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <h2 id="search-comics-title">Comics (<?php echo count($comics); ?>)</h2>
                            <a class="btn btn-outline-light btn-sm" href="comics.php#latest-comics">All Comics</a>
                        </div>

                        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                            <?php foreach ($comics as $comic): ?>
                                <?php
                                $coverPath = resolveSafeAssetPath($comic["cover_image"] ?? null);
                                $publicationDate = $comic["publication_date"] ?? "";
                                $formattedDate = $publicationDate !== "" ? date("F j, Y", strtotime($publicationDate)) : "Unknown";
                                $comicDetailHref = "comic.php?id=" . (int) $comic["id"];
                                ?>
                                <div class="col">
                                    <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                        <div class="search-page__media-frame">
                                            <?php if ($coverPath !== null): ?>
                                                <img
                                                    class="card-img-top search-page__media-img"
                                                    src="../<?php echo htmlspecialchars($coverPath, ENT_QUOTES, "UTF-8"); ?>"
                                                    alt="<?php echo htmlspecialchars($comic["title"] . (!empty($comic["issue_number"]) ? " " . $comic["issue_number"] : "") . " cover", ENT_QUOTES, "UTF-8"); ?>"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            <?php else: ?>
                                                <div class="search-page__media-placeholder">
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
                                            <h3 class="card-title h5 mb-0">
                                                <a href="<?php echo $comicDetailHref; ?>" class="text-light text-decoration-none">
                                                    <?php echo htmlspecialchars($comic["title"], ENT_QUOTES, "UTF-8"); ?>
                                                </a>
                                                <?php if (!empty($comic["issue_number"])): ?>
                                                    <span class="badge bg-danger ms-2">
                                                        <?php echo htmlspecialchars($comic["issue_number"], ENT_QUOTES, "UTF-8"); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </h3>

                                            <p class="card-text text-secondary mt-2">
                                                <?php echo htmlspecialchars($comic["description"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                            </p>

                                            <ul class="list-unstyled small text-secondary mt-auto pt-2 mb-3">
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

                                            <a class="btn btn-outline-light btn-sm align-self-start" href="<?php echo $comicDetailHref; ?>">View Issue Details</a>
                                        </div>
                                    </article>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </main>

        <?php renderFooter("../", "search"); ?>
    </div>
</body>
</html>
