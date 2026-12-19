# Spider-Man Universe V3

A database-driven web application built with **PHP 8.3 (Native)**, **PDO**, **MariaDB/MySQL**, **HTML5**, **CSS3**, and **Bootstrap 5.3.9** to explore Spider-Man movies, characters, comic issues, multiverse worlds, user profiles, favorites, and contact messaging.

## Key Features

- **Authentication & Identity Selection**: Registration, login, logout, session regeneration, Spider-Man identity selection (`auth/choose-identity.php`), and token-based password reset / email verification structure (`auth/forgot-password.php`, `auth/reset-password.php`, `auth/verify-email.php`).
- **Identity-Based Theme System**: Dynamically applies the user's selected Spider-Man identity palette (`themes` table) with contrast-safe CSS custom properties across navigation, buttons, headings, cards, and profile elements.
- **Movies, Characters, Comics & Universes**: Database-driven listing and detail pages (`pages/movies.php`, `pages/movie.php`, `pages/characters.php`, `pages/character.php`, `pages/comics.php`, `pages/comic.php`, `pages/universes.php`) powered by relational join tables (`movie_genres`, `movie_characters`, `character_universes`, `comic_characters`, `comic_universes`).
- **User Profile & Secure Avatar Upload**: View/edit username, bio, Spider-Man identity, email verification status, favorite counts/items, and upload/replace `JPG`/`JPEG`/`PNG`/`WEBP` profile images (`pages/profile.php`).
- **Favorites System**: Authenticated users can add/remove favorite movies and characters (`pages/favorites.php`, `pages/favorite_action.php`) with CSRF protection and duplicate prevention.
- **Global Search**: Unified search across movies, characters, and comics (`pages/search.php`) with clickable links to detail pages.
- **Contact & Admin Console**: CSRF-protected contact form (`pages/contact.php`) backed by `contact_messages`, and a role-protected administrator console (`pages/admin-messages.php`) for reviewing messages and updating statuses.

## Local Setup (XAMPP / Windows)

1. Point Apache `DocumentRoot` to the project directory (`G:\HTML Project Study\Spider-Man-Universe\Spider-Man-Universe-V.3`).
2. Start **Apache** and **MariaDB** (configured on host `127.0.0.1`, port `3307`, database `spiderman_universe`).
3. Ensure the `spiderman_universe` database is imported and apply `database/migrations.sql` (adds `user_tokens` non-destructively via `CREATE TABLE IF NOT EXISTS`).
4. Open `http://localhost/index.php` in your browser.

For full architecture, security, and testing details, see [PROJECT_FINAL_REPORT.md](PROJECT_FINAL_REPORT.md).


## Latest Enhancements
- **Light & Dark Mode** (native PHP session toggle via `toggle-mode.php`, zero JS)
- **Identity-based themes** (`Peter Parker`, `Miles Morales`, `Gwen Stacy`, `Miguel O'Hara`, `Venom`) applied consistently in both Light and Dark modes
- **V2 Spider-Web Timeline** (`#timeline` on homepage with SVG hover expansion)
- **6 integrated HTML5 videos** (`assets/vido/`) and **background soundtrack player** (`assets/sound/` — native `<audio controls>`, browser autoplay restrictions apply)
- **Subtle CSS 3D hover polish** for Our Characters and Popular Movies
