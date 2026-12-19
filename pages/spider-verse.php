<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore Miles Morales and the connected worlds of the Spider-Verse films.">
    <title>Spider-Verse | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("spider-verse", "../", $authUser); ?>

    <div class="site-shell spider-verse-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero spider-verse-page__hero" aria-labelledby="spider-verse-hero-title">
                <img class="hero__background" src="../assets/images/Spider-Verse/imge-spider8.jpeg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">More than one universe</p>
                    <h1 id="spider-verse-hero-title">ENTER THE SPIDER-VERSE</h1>
                    <p class="hero__description">Follow Miles Morales as he discovers a wider web of Spider-heroes and worlds beyond his own.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#spider-verse">Explore the Films</a>
                        <a class="btn btn-outline-light" href="movies.php">All Spider-Man Movies</a>
                    </div>
                </div>
            </section>

            <section class="content-section" id="spider-verse" aria-labelledby="spider-verse-title">
                <h2 id="spider-verse-title">Spider-Verse Films</h2>
                <div class="row row-cols-1 row-cols-lg-2 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider8.jpeg" alt="Miles Morales, Spider-Gwen, and other Spider-heroes together in a colorful multiverse scene" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man: Into the Spider-Verse</h3>
                                <p class="spider-verse-page__description text-secondary">Miles Morales discovers his powers and meets Spider-heroes from other dimensions.</p>
                                <p class="card-text text-secondary">2018</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider9.jpeg" alt="Miles Morales surrounded by Spider-people from across the multiverse" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man: Across the Spider-Verse</h3>
                                <p class="spider-verse-page__description text-secondary">Miles travels across dimensions and encounters Spider-heroes from many worlds.</p>
                                <p class="card-text text-secondary">2023</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="spider-verse-video" aria-labelledby="spider-verse-video-title">
                <h2 id="spider-verse-video-title">Spider-Verse Spotlight</h2>
                <div class="video-spotlight card bg-dark border-secondary text-light mt-3">
                    <div class="ratio ratio-16x9">
                        <video class="video-feature-card__media" controls preload="metadata" playsinline poster="../assets/images/branding/spider-verse-bg.jpg" aria-label="Spider-Verse feature video with independent audio controls">
                            <source src="../assets/vido/spider-verse-extra.mp4" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                    </div>
                </div>
            </section>
        </main>

        <?php renderFooter("../", "spider-verse"); ?>
    </div>
</body>
</html>
