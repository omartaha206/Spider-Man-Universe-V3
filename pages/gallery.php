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
    <meta name="description" content="Browse Spider-Man character portraits, movie posters, background art, and Spider-Verse illustrations.">
    <title>Gallery | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("gallery", "../", $authUser); ?>

    <div class="site-shell gallery-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero gallery-page__hero" aria-labelledby="gallery-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">A universe in every frame</p>
                    <h1 id="gallery-hero-title">SPIDER-MAN GALLERY</h1>
                    <p class="hero__description">Explore the heroes, worlds, movie imagery, and multiverse art found throughout Spider-Man's universe.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#gallery">Explore the Gallery</a>
                        <a class="btn btn-outline-light" href="spider-verse.php">Visit the Spider-Verse</a>
                    </div>
                </div>
            </section>

            <section class="content-section gallery-page__content" id="gallery" aria-labelledby="gallery-title">
                <h2 id="gallery-title">Gallery</h2>

                <section class="gallery-page__category" aria-labelledby="gallery-characters-title">
                    <h3 id="gallery-characters-title">Characters</h3>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/characters/Doctor%20Octopus.jpg" alt="Doctor Octopus surrounded by his mechanical tentacles" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Doctor Octopus</h4>
                                    <p class="card-text text-secondary">A formidable Spider-Man foe with powerful mechanical arms.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/characters/Green%20Goblin.jpg" alt="The Green Goblin in his green armored costume" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Green Goblin</h4>
                                    <p class="card-text text-secondary">A dangerous adversary from Spider-Man's New York.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/characters/Mary%20Jane%20Watson.jpg" alt="Mary Jane Watson in a portrait from the Spider-Man films" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Mary Jane Watson</h4>
                                    <p class="card-text text-secondary">A close friend whose life is connected to Peter Parker's.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="gallery-page__category" aria-labelledby="gallery-movies-title">
                    <h3 id="gallery-movies-title">Movies</h3>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/movies/The%20Amazing%20Spider-Man%202.jpg" alt="The Amazing Spider-Man 2 movie poster showing Spider-Man and characters from the film" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">The Amazing Spider-Man 2</h4>
                                    <p class="card-text text-secondary">Movie poster artwork featuring Spider-Man in New York.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/movies/Spider-Man%20Homecoming.jpg" alt="Spider-Man: Homecoming movie poster with Spider-Man above the city" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Spider-Man: Homecoming</h4>
                                    <p class="card-text text-secondary">Movie poster artwork from Peter Parker's New York adventures.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/movies/Spider-Man%20Far%20From%20Home.jpg" alt="Spider-Man: Far From Home movie poster featuring Spider-Man and Mysterio" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Spider-Man: Far From Home</h4>
                                    <p class="card-text text-secondary">Movie poster imagery from an adventure beyond New York.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="gallery-page__category" aria-labelledby="gallery-backgrounds-title">
                    <h3 id="gallery-backgrounds-title">Backgrounds</h3>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/Backgrounds/imge-spider2.jpeg" alt="Spider-Man surrounded by a colorful collage of comic panels" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Comic Panel Collage</h4>
                                    <p class="card-text text-secondary">A layered illustration inspired by Spider-Man's comic-book world.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/Backgrounds/register-bg.jpeg" alt="Spider-Man dramatic red and dark cinematic artwork" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Marvel Montage</h4>
                                    <p class="card-text text-secondary">A graphic collage of Marvel heroes and characters.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>

                <section class="gallery-page__category" aria-labelledby="gallery-spider-verse-title">
                    <h3 id="gallery-spider-verse-title">Spider-Verse</h3>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider6.jpg" alt="A comic-style montage of Spider-Man villains" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Spider-Man's Rogues Gallery</h4>
                                    <p class="card-text text-secondary">Comic-style artwork featuring a gathering of Spider-Man villains.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider7.jpg" alt="Monochrome Spider-Man Noir-style artwork with oversized lettering" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Noir in the Spider-Verse</h4>
                                    <p class="card-text text-secondary">A high-contrast, noir-inspired Spider-Man illustration.</p>
                                </div>
                            </article>
                        </div>
                        <div class="col">
                            <article class="card h-100 bg-dark border-secondary text-light gallery-page__card">
                                <div class="ratio ratio-16x9">
                                    <img class="card-img-top object-fit-cover" src="../assets/images/Spider-Verse/imge-spider8.jpeg" alt="Spider-heroes gathered in a colorful multiverse illustration" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body">
                                    <h4 class="card-title h5">Across the Many Worlds</h4>
                                    <p class="card-text text-secondary">A vivid illustration bringing Spider-heroes together across dimensions.</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>
            </section>
        </main>

        <?php renderFooter("../", "gallery"); ?>
    </div>
</body>
</html>
