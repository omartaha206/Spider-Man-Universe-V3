<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/app.php";

$authUser = getCurrentAuthUser($conn);
$activeTheme = getActiveUserTheme($conn, $authUser);

?>



<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore the movies, characters, comics, and worlds of the Spider-Man Universe.">
    <title>Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="assets/images/branding/favicon.png">
    <link rel="stylesheet" href="css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("home", "", $authUser); ?>

    <div class="site-shell">
        <?php renderTopbar("", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero hero--video-carousel" id="home" aria-labelledby="hero-title">
                <input class="hero-carousel__radio" type="radio" name="hero-slide" id="hero-slide-1" checked>
                <input class="hero-carousel__radio" type="radio" name="hero-slide" id="hero-slide-2">
                <input class="hero-carousel__radio" type="radio" name="hero-slide" id="hero-slide-3">

                <div class="hero-carousel__slides">
                    <div class="hero-carousel__slide hero-carousel__slide--1">
                        <video class="hero-carousel__video" autoplay muted loop playsinline controls preload="metadata" poster="assets/images/Backgrounds/imge-spider2.jpeg" aria-label="Homepage background video 1 — Into the Web with independent audio controls">
                            <source src="assets/vido/home-feature-1.mp4" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                    </div>
                    <div class="hero-carousel__slide hero-carousel__slide--2">
                        <video class="hero-carousel__video" autoplay muted loop playsinline controls preload="metadata" poster="assets/images/Backgrounds/imge-spider3.jpg" aria-label="Homepage background video 2 — Friendly Neighborhood with independent audio controls">
                            <source src="assets/vido/home-feature-2.mp4" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                    </div>
                    <div class="hero-carousel__slide hero-carousel__slide--3">
                        <video class="hero-carousel__video" autoplay muted loop playsinline controls preload="metadata" poster="assets/images/Spider-Verse/imge-spider8.jpeg" aria-label="Homepage background video 3 — Multiverse Showcase with independent audio controls">
                            <source src="assets/vido/home-feature-3.mp4" type="video/mp4">
                            Your browser does not support HTML5 video.
                        </video>
                    </div>
                </div>

                <div class="hero-carousel__overlay" aria-hidden="true"></div>

                <div class="hero-carousel__nav hero-carousel__nav--1" aria-label="Hero background slide 1 controls">
                    <label for="hero-slide-3" class="hero-carousel__arrow hero-carousel__arrow--prev" role="button" tabindex="0" aria-label="Previous background video" title="Previous video (3/3)">&#8249;</label>
                    <label for="hero-slide-2" class="hero-carousel__arrow hero-carousel__arrow--next" role="button" tabindex="0" aria-label="Next background video" title="Next video (2/3)">&#8250;</label>
                </div>
                <div class="hero-carousel__nav hero-carousel__nav--2" aria-label="Hero background slide 2 controls">
                    <label for="hero-slide-1" class="hero-carousel__arrow hero-carousel__arrow--prev" role="button" tabindex="0" aria-label="Previous background video" title="Previous video (1/3)">&#8249;</label>
                    <label for="hero-slide-3" class="hero-carousel__arrow hero-carousel__arrow--next" role="button" tabindex="0" aria-label="Next background video" title="Next video (3/3)">&#8250;</label>
                </div>
                <div class="hero-carousel__nav hero-carousel__nav--3" aria-label="Hero background slide 3 controls">
                    <label for="hero-slide-2" class="hero-carousel__arrow hero-carousel__arrow--prev" role="button" tabindex="0" aria-label="Previous background video" title="Previous video (2/3)">&#8249;</label>
                    <label for="hero-slide-1" class="hero-carousel__arrow hero-carousel__arrow--next" role="button" tabindex="0" aria-label="Next background video" title="Next video (1/3)">&#8250;</label>
                </div>

                <div class="hero-carousel__dots" role="group" aria-label="Choose background video">
                    <label for="hero-slide-1" class="hero-carousel__dot hero-carousel__dot--1" title="Show video 1: Into the Web">1</label>
                    <label for="hero-slide-2" class="hero-carousel__dot hero-carousel__dot--2" title="Show video 2: Friendly Neighborhood">2</label>
                    <label for="hero-slide-3" class="hero-carousel__dot hero-carousel__dot--3" title="Show video 3: Multiverse Showcase">3</label>
                </div>

                <div class="hero__content hero-carousel__content">
                    <p class="hero__eyebrow">One hero. Many worlds.</p>
                    <h1 id="hero-title">SPIDER-MAN UNIVERSE</h1>
                    <p class="hero__description">Swing into the stories, heroes, and unforgettable adventures that make every Spider-Man world unique. Switch reels with the arrows or use the video bar below for sound.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="pages/movies.php">Explore Movies</a>
                        <a class="btn btn-outline-light" href="pages/characters.php">Discover Characters</a>
                    </div>
                </div>
            </section>

            <section class="content-section" id="popular-movies" aria-labelledby="popular-movies-title">
                <h2 id="popular-movies-title">Popular Movies</h2>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/spider%20man%20poster%201%20(1).jpg" alt="Spider-Man movie poster featuring Tobey Maguire">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=1" class="stretched-link text-decoration-none">Spider-Man</a></h3>
                                <p class="card-text text-secondary">2002</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/spider%20man%20poster%202%20(1).jpg" alt="Spider-Man 2 movie poster featuring Spider-Man and Mary Jane">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=2" class="stretched-link text-decoration-none">Spider-Man 2</a></h3>
                                <p class="card-text text-secondary">2004</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/spider%20man%20poster%203%20(1).jpg" alt="Spider-Man 3 movie poster featuring Spider-Man in red and black suits">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=3" class="stretched-link text-decoration-none">Spider-Man 3</a></h3>
                                <p class="card-text text-secondary">2007</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/The%20Amazing%20Spider-Man.jpg" alt="The Amazing Spider-Man movie poster featuring Andrew Garfield">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=4" class="stretched-link text-decoration-none">The Amazing Spider-Man</a></h3>
                                <p class="card-text text-secondary">2012</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/The Amazing Spider-Man 2.jpg" alt="The Amazing Spider-Man 2 movie poster">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=5" class="stretched-link text-decoration-none">The Amazing Spider-Man 2</a></h3>
                                <p class="card-text text-secondary">2014</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/Spider-Man Homecoming.jpg" alt="Spider-Man: Homecoming movie poster">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=6" class="stretched-link text-decoration-none">Spider-Man: Homecoming</a></h3>
                                <p class="card-text text-secondary">2017</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/Spider-Man Far From Home.jpg" alt="Spider-Man: Far From Home movie poster">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=7" class="stretched-link text-decoration-none">Spider-Man: Far From Home</a></h3>
                                <p class="card-text text-secondary">2019</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light movie-card-3d">
                            <img class="card-img-top" loading="lazy" decoding="async" src="assets/images/movies/spider%20man%20no%20way%20home%20.jpg" alt="Spider-Man: No Way Home movie poster">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/movie.php?id=8" class="stretched-link text-decoration-none">Spider-Man: No Way Home</a></h3>
                                <p class="card-text text-secondary">2021</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="characters" aria-labelledby="characters-title">
                <h2 id="characters-title">Our Characters</h2>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-4 mt-1 character-grid-3d">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light character-card-3d">
                            <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/characters/Tobey%20Maguire%20Era.jpg" alt="Tobey Maguire wearing the classic Spider-Man suit" width="400" height="600">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/character.php?id=1" class="stretched-link text-decoration-none">Tobey Maguire</a></h3>
                                <p class="card-text text-secondary">Peter Parker</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light character-card-3d">
                            <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/characters/andro.jpg" alt="Andrew Garfield wearing the Amazing Spider-Man suit" width="400" height="600">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/character.php?id=1" class="stretched-link text-decoration-none">Andrew Garfield</a></h3>
                                <p class="card-text text-secondary">Peter Parker</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light character-card-3d">
                            <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/characters/tome.jpg" alt="Tom Holland wearing the Spider-Man suit" width="400" height="600">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/character.php?id=1" class="stretched-link text-decoration-none">Tom Holland</a></h3>
                                <p class="card-text text-secondary">Peter Parker</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light character-card-3d">
                            <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/characters/Miles%20Morales.jpg" alt="Miles Morales in his black and red Spider-Man suit" width="400" height="600">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/character.php?id=2" class="stretched-link text-decoration-none">Miles Morales</a></h3>
                                <p class="card-text text-secondary">Brooklyn's Spider-Man</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light character-card-3d">
                            <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/characters/Gwen%20Stacy.jpg" alt="Spider-Gwen wearing her white hood and spider suit" width="400" height="600">
                            <div class="card-body">
                                <h3 class="card-title h5"><a href="pages/character.php?id=3" class="stretched-link text-decoration-none">Spider-Gwen</a></h3>
                                <p class="card-text text-secondary">Gwen Stacy</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="timeline" aria-labelledby="timeline-title">
                <h2 id="timeline-title">Spider-Man Through the Years</h2>
                <div class="timeline mt-4">
                    <article class="timeline-card">
                        <div class="timeline-card__content">
                            <h3>1962</h3>
                            <p>Spider-Man first appeared in <strong>Amazing Fantasy #15</strong>, created by Stan Lee and Steve Ditko.</p>
                        </div>
                    </article>

                    <article class="timeline-card">
                        <div class="timeline-card__content">
                            <h3>2002</h3>
                            <p>Spider-Man swung onto the big screen in a landmark live-action film directed by Sam Raimi.</p>
                        </div>
                    </article>

                    <article class="timeline-card">
                        <div class="timeline-card__content">
                            <h3>2018</h3>
                            <p><strong>Spider-Man: Into the Spider-Verse</strong> introduced audiences to Miles Morales and an animated multiverse.</p>
                        </div>
                    </article>

                    <article class="timeline-card">
                        <div class="timeline-card__content">
                            <h3>2023</h3>
                            <p><strong>Across the Spider-Verse</strong> expanded the web of worlds, uniting Spider-Heroes from every dimension.</p>
                        </div>
                    </article>
                </div>
            </section>

            <section class="content-section" id="featured-videos" aria-labelledby="featured-videos-title">
                <h2 id="featured-videos-title">Featured Videos</h2>
                <div class="row row-cols-1 row-cols-lg-3 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light video-feature-card">
                            <div class="ratio ratio-16x9">
                                <video class="video-feature-card__media" controls preload="metadata" playsinline poster="assets/images/Backgrounds/imge-spider2.jpeg" aria-label="Featured video 1 with independent audio controls">
                                    <source src="assets/vido/home-feature-1.mp4" type="video/mp4">
                                    Your browser does not support HTML5 video.
                                </video>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Into the Web</h3>
                                <p class="card-text text-secondary">Featured Spider-Man Universe motion reel.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light video-feature-card">
                            <div class="ratio ratio-16x9">
                                <video class="video-feature-card__media" controls preload="metadata" playsinline poster="assets/images/Backgrounds/imge-spider3.jpg" aria-label="Featured video 2 with independent audio controls">
                                    <source src="assets/vido/home-feature-2.mp4" type="video/mp4">
                                    Your browser does not support HTML5 video.
                                </video>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Friendly Neighborhood</h3>
                                <p class="card-text text-secondary">Classic Spider-Man moments across New York City.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light video-feature-card">
                            <div class="ratio ratio-16x9">
                                <video class="video-feature-card__media" controls preload="metadata" playsinline poster="assets/images/Spider-Verse/imge-spider8.jpeg" aria-label="Featured video 3 with independent audio controls">
                                    <source src="assets/vido/home-feature-3.mp4" type="video/mp4">
                                    Your browser does not support HTML5 video.
                                </video>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Multiverse Showcase</h3>
                                <p class="card-text text-secondary">Explore heroes colliding across the Spider-Verse.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="spider-verse" aria-labelledby="spider-verse-title">
                <h2 id="spider-verse-title">Spider-Verse</h2>
                <div class="row row-cols-1 row-cols-lg-2 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/Spider-Verse/imge-spider8.jpeg" alt="Spider-Man, Miles Morales, Spider-Gwen, and other heroes together in a colorful Spider-Verse scene">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man: Into the Spider-Verse</h3>
                                <p class="card-text text-secondary">2018</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/Spider-Verse/imge-spider9.jpeg" alt="Miles Morales surrounded by Spider-people from across the multiverse">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man: Across the Spider-Verse</h3>
                                <p class="card-text text-secondary">2023</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="latest-comics" aria-labelledby="latest-comics-title">
                <h2 id="latest-comics-title">Spider-Man Artwork</h2>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4 mt-1">
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/Backgrounds/imge-spider2.jpeg" alt="Spider-Man leaping through a collage of comic panels">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Spider-Man Comic Art</h3>
                                <p class="card-text text-secondary">Explore the artistic world of Spider-Man.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/branding/spider-verse-bg.jpg" alt="Spider-Heroes from across the Spider-Verse">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title h5">Marvel Universe</h3>
                                <p class="card-text text-secondary">Discover the heroes and characters across the Marvel universe.</p>
                            </div>
                        </article>
                    </div>
                    <div class="col">
                        <article class="card h-100 bg-dark border-secondary text-light">
                            <div class="ratio ratio-16x9">
                                <img class="card-img-top object-fit-cover" loading="lazy" decoding="async" src="assets/images/Spider-Verse/imge-spider6.jpg" alt="A comic-style montage of Spider-Man villains">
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

        <?php renderFooter("", "home"); ?>
    </div>
</body>
</html>
