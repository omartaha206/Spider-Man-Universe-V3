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
    <meta name="description" content="Learn about Spider-Man Universe V3, a fan-made guide to Spider-Man movies, characters, artwork, and more.">
    <title>About | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("about", "../", $authUser); ?>

    <div class="site-shell about-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero about-page__hero" aria-labelledby="about-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">One hero. Many worlds.</p>
                    <h1 id="about-hero-title">ABOUT SPIDER-MAN UNIVERSE</h1>
                    <p class="hero__description">A place to explore the stories, characters, and artwork found across Spider-Man's many worlds.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#about-the-site">Discover the Universe</a>
                        <a class="btn btn-outline-light" href="movies.php">Explore Movies</a>
                    </div>
                </div>
            </section>

            <section class="content-section about-page__overview" id="about-the-site" aria-labelledby="about-title">
                <h2 id="about-title">A Guide to the Spider-Man Universe</h2>
                <div class="row align-items-center g-4 g-lg-5 mt-2">
                    <div class="col-12 col-lg-7">
                        <p class="about-page__intro">Spider-Man Universe V3 is a fan-made website created to bring together information and imagery inspired by Spider-Man's stories across film, animation, and artwork.</p>
                        <p class="about-page__copy">Browse movie highlights, meet familiar heroes and characters, explore animated worlds, and discover illustrations from the project's image collection. Each section offers a different way to navigate this broad web of adventures.</p>
                        <p class="about-page__copy">This independent project is for exploration and appreciation. It does not claim an official affiliation with Marvel or any film studio.</p>
                    </div>
                    <div class="col-12 col-lg-5">
                        <figure class="about-page__feature mb-0">
                            <img class="img-fluid rounded-3" src="../assets/images/Backgrounds/imge-spider2.jpeg" alt="Spider-Man artwork arranged as a colorful comic-panel collage" loading="lazy" decoding="async">
                            <figcaption class="mt-2 text-secondary">A collection of Spider-Man-inspired imagery and worlds.</figcaption>
                        </figure>
                    </div>
                </div>
            </section>

            <section class="content-section about-page__categories" id="explore" aria-labelledby="categories-title">
                <h2 id="categories-title">Explore the Universe</h2>
                <p class="about-page__section-intro">Choose a corner of the site and start exploring.</p>

                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light about-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/movies/The%20Amazing%20Spider-Man%202.jpg" alt="The Amazing Spider-Man 2 movie poster artwork" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Movies</h3>
                                <p class="card-text text-secondary">Browse live-action and animated Spider-Man movie pages.</p>
                                <a class="btn btn-outline-light btn-sm mt-2" href="movies.php">Explore Movies</a>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light about-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/characters/Tobey%20Maguire%20Era.jpg" alt="Spider-Man character portrait from the Tobey Maguire era" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Characters</h3>
                                <p class="card-text text-secondary">Meet the heroes and supporting characters across these stories.</p>
                                <a class="btn btn-outline-light btn-sm mt-2" href="characters.php">Meet the Characters</a>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light about-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider8.jpeg" alt="Spider-heroes gathered in a colorful multiverse illustration" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Verse</h3>
                                <p class="card-text text-secondary">Step into animated adventures that connect Spider-heroes across worlds.</p>
                                <a class="btn btn-outline-light btn-sm mt-2" href="spider-verse.php">Enter the Spider-Verse</a>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light about-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Backgrounds/register-bg.jpeg" alt="Spider-Man comic and cinematic poster artwork" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Comics &amp; Artwork</h3>
                                <p class="card-text text-secondary">View illustrations and visual collections inspired by Spider-Man's world.</p>
                                <a class="btn btn-outline-light btn-sm mt-2" href="comics.php">View Artwork</a>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light about-page__card">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider7.jpg" alt="Monochrome Spider-Man Noir-style artwork" loading="lazy" decoding="async">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Gallery</h3>
                                <p class="card-text text-secondary">Explore selected character, movie, background, and multiverse images.</p>
                                <a class="btn btn-outline-light btn-sm mt-2" href="gallery.php">Browse the Gallery</a>
                            </div>
                        </article>
                    </div>
                </div>
            </section>
        </main>

        <?php renderFooter("../", "about"); ?>
    </div>
</body>
</html>
