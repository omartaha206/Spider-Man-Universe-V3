# Spider-Man Universe V3 — Final Project Report

## 1. Project Overview

**Spider-Man Universe V3** is a full-stack, database-driven web application designed for exploring the Spider-Man filmography, characters, classic comic book issues, and multiverse worlds. Built on top of the existing frontend layout and dark red/blue visual identity, the application integrates server-side PHP Native logic, PDO database operations, user authentication, identity-based theming, user profiles with secure avatar uploads, favorites management, global search, contact messaging, and an administrator message review console.

---

## 2. Technologies Used

- **Backend**: PHP 8.3.37 (Native PHP, no external frameworks)
- **Database**: MariaDB (via XAMPP, port `3307`) with **PDO** (`PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`, `PDO::ATTR_EMULATE_PREPARES => false`)
- **Web Server**: Apache 2.4 (`http://localhost/`, port `80`)
- **Frontend**: HTML5, CSS3 (`css/style.css`), Bootstrap 5.3.9 (CDN)
- **PHP Extensions Used**: `pdo_mysql`, `fileinfo` (`finfo_file` for MIME verification), `session`, `openssl` / `random`

---

## 3. Database Structure

Database name: `spiderman_universe` (`utf8mb4`)

### Core & Relational Tables (16 Existing Tables)
1. `roles` — Role definitions (`1` = `admin`, `2` = `user`).
2. `users` — User accounts (`role_id`, `spider_identity_id`, `favorite_character_id`, `username`, `email`, `password_hash`, `profile_image`, `bio`, `is_active`, `email_verified_at`, `created_at`, `updated_at`).
3. `universes` — Multiverse worlds (`Earth-616`, `Earth-1610`, `Spider-Verse`, `Earth-928`, `Sony Spider-Man Universe`).
4. `characters` — 10 Spider-Man heroes and villains with `name`, `real_name`, `alias`, `description`, `image`, `character_type`.
5. `character_universes` — Many-to-many links between `characters` and `universes` (13 rows).
6. `themes` — 5 identity-based color palettes linked by `character_id`.
7. `genres` — 8 movie genres.
8. `movies` — 10 Spider-Man films (8 `live_action`, 2 `animated`) with `release_date`, `director`, `cast_members`, `synopsis`, `poster`, `trailer_url`, `duration_minutes`.
9. `movie_genres` — Many-to-many links between `movies` and `genres` (33 rows).
10. `movie_characters` — Many-to-many links with `character_role` (16 rows).
11. `comics` — 10 classic Spider-Man comic issues (`cover_image` populated for the 5 featured issues; `NULL` for the remaining 5).
12. `comic_characters` — Many-to-many links with `character_role` (16 rows).
13. `comic_universes` — Many-to-many links between `comics` and `universes` (10 rows).
14. `user_favorite_movies` — Composite primary key `(user_id, movie_id)` with `ON DELETE CASCADE`.
15. `user_favorite_characters` — Composite primary key `(user_id, character_id)` with `ON DELETE CASCADE`.
16. `contact_messages` — Submitted contact inquiries (`user_id` nullable FK, `name`, `email`, `subject`, `message`, `status` enum `'new' | 'read' | 'replied'`, `created_at`).

### Safe Additive Migration (1 Added Table)
17. `user_tokens` (defined in `database/migrations.sql`) — Stores SHA-256 hashes (`token_hash`) of single-use, expiring tokens (`token_type` enum `'password_reset' | 'email_verification'`, `expires_at`, `used_at`) linked to `users(id)` via `ON DELETE CASCADE`.

---

## 4. Implemented Features

- **Consistent Navigation & Auth Shell (`config/app.php`)**: Shared `renderSidebar()`, `renderTopbar()`, and `renderFooter()` helpers across all PHP pages (`index.php` and `pages/*.php`, including converted `spider-verse.php`, `gallery.php`, and `about.php`). Guests see **Login** and **Register**; logged-in users see **Welcome, username**, active theme indicator, **Profile**, and **Logout**; admins additionally see **Messages (Admin)**.
- **Identity-Based Theme System (`config/app.php`, `css/style.css`)**: Automatically applies the logged-in user's selected identity theme (`Peter Parker`, `Miles Morales`, `Gwen Stacy`, `Miguel O'Hara`) using contrast-checked CSS custom properties (`--theme-accent`, `--theme-accent-text`, `--theme-secondary`, `--theme-highlight`, `--theme-accent-soft`) across navigation indicators, buttons, eyebrows, section headings, card borders, and profile elements without compromising dark-mode readability.
- **Movies, Characters, Comics, Universes & Detail Views**:
  - `pages/movies.php` & `pages/movie.php`: Live-action and animated films, runtime, director, genre tags, full cast/synopsis, featured characters, trailer link, and favorite controls.
  - `pages/characters.php` & `pages/character.php`: Character cards, universe badges, appearances across movies and comics, identity theme swatches, and favorite controls.
  - `pages/comics.php` & `pages/comic.php`: Displays the 5 early comic issues (`LIMIT 5`) with full uncropped cover framing (`object-fit: contain` inside `3:4` frames), universe/character tags, and issue detail pages.
  - `pages/universes.php`: Displays all 5 universes from `universes` alongside linked characters and comics.
- **User Profile System (`pages/profile.php`)**: Displays and edits username, bio, Spider-Man identity, and uploaded/fallback circular profile avatar; displays email verification status, member-since date, active theme swatches, favorite counts, and embedded **My Favorite Movies** and **My Favorite Characters** lists with removal controls.
- **Contact & Admin Console (`pages/contact.php`, `pages/admin-messages.php`)**: Public/authenticated contact submission with server-side validation and CSRF protection; admin-only console (`roles.role_name === 'admin'`) for reviewing submitted messages and updating statuses (`New`, `Read`, `Replied`).

---

## 5. Authentication Architecture

- **Registration (`auth/register.php`)**: Validates username length (`>= 3`), email format, password length (`>= 8`), confirmation match, and uniqueness; hashes passwords with `password_hash(..., PASSWORD_DEFAULT)`; regenerates session ID; sets `$_SESSION['user_id']` and `$_SESSION['username']`; redirects to `auth/choose-identity.php`.
- **Identity Selection (`auth/choose-identity.php`)**: Requires active session; restricts selection to permitted Spider-Man identities (`Peter Parker`, `Miles Morales`, `Gwen Stacy`, `Miguel O'Hara`); persists `users.spider_identity_id`.
- **Login (`auth/login.php`)**: Authenticates by username or email using `password_verify()` and verifies `is_active == 1`; regenerates session ID (`session_regenerate_id(true)`); validates local `redirect` targets via `resolveSafeLocalRedirect()`.
- **Logout (`auth/logout.php`)**: Clears `$_SESSION`, expires the session cookie, destroys the session, and redirects to `auth/login.php`.
- **Session Guard (`auth/check_auth.php` & `getCurrentAuthUser()`)**: Redirects unauthenticated visitors to `auth/login.php?redirect=...` and re-validates `is_active = 1` and user role from the database on each request.
- **Token-Based Recovery & Verification (`config/token_helper.php`, `auth/forgot-password.php`, `auth/reset-password.php`, `auth/verify-email.php`)**: Generates 32-byte `random_bytes` tokens, stores only SHA-256 `token_hash` in `user_tokens` with expiration (`30` min for reset, `24` hr for verification), avoids email enumeration, and consumes tokens atomically inside a database transaction (`FOR UPDATE` + `used_at IS NULL`) to prevent reuse.

---

## 6. Favorites Architecture

- **Helper (`config/favorites_helper.php`)**: `getUserFavoriteIds()` and `updateUserFavorite()` handle both `movie` (`user_favorite_movies`) and `character` (`user_favorite_characters`) types uniformly.
- **Action Endpoint (`pages/favorite_action.php`)**: Enforces authentication, `POST` method, CSRF token validation, positive integer `item_id`, entity existence checks, duplicate prevention (`SELECT 1` + `INSERT IGNORE`), and strict ownership (`WHERE user_id = $_SESSION['user_id']`).
- **Views (`pages/favorites.php`, `pages/profile.php`, `pages/movies.php`, `pages/characters.php`, `pages/movie.php`, `pages/character.php`)**: Display favorited status badges, toggle forms, empty states, and validated `return_to` redirects.

---

## 7. Search Architecture

- **Global Entry (`renderTopbar()` in `config/app.php`)**: All topbar search forms across root and `pages/` submit `GET` requests to `pages/search.php?q=...`.
- **Query Execution (`pages/search.php`)**: Trims input, escapes `LIKE` wildcards (`!`, `%`, `_` with `ESCAPE '!'`), and runs PDO prepared statements across:
  - `movies` (`title`, `synopsis`, `director`, `cast_members`)
  - `characters` (`name`, `real_name`, `alias`, `description`)
  - `comics` (`title`, `issue_number`, `writer`, `artist`, `publisher`, `description`)
- **Presentation**: Groups results into Movies, Characters, and Comics with clickable titles/buttons linking to `movie.php?id=...`, `character.php?id=...`, and `comic.php?id=...`, plus clean empty-input and zero-results states.

---

## 8. Admin Functionality

- **Access Control (`pages/admin-messages.php`)**:
  - Unauthenticated requests are redirected (`302`) to `auth/login.php?redirect=../pages/admin-messages.php`.
  - Authenticated users whose `roles.role_name !== 'admin'` receive `HTTP 403 Forbidden` (`Access denied`).
  - The `Messages (Admin)` link in the sidebar is rendered only when `isUserAdmin($authUser)` evaluates to `true`.
- **Capabilities**: Displays all records from `contact_messages` (joined with `users` to show registered account usernames when present) ordered newest-first, and allows updating status (`new`, `read`, `replied`) via CSRF-protected `POST` + PDO prepared `UPDATE`.

---

## 9. Security Measures

- **SQL Injection Prevention**: 100% PDO prepared statements with `ATTR_EMULATE_PREPARES => false`.
- **XSS Prevention**: All database-sourced and user-supplied output is escaped with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **CSRF Protection**: Per-session 256-bit `random_bytes` token verified with `hash_equals()` on all state-changing `POST` forms (`favorite_action.php`, `profile.php`, `contact.php`, `admin-messages.php`, `forgot-password.php`, `reset-password.php`, `verify-email.php`).
- **Authentication & Session Hygiene**: `password_hash()` / `password_verify()`, `session_regenerate_id(true)` on login and registration, full cookie + session destruction on logout, and removal of the legacy unauthenticated `auth/reset_password.php` script.
- **File Upload Hardening (`pages/profile.php`, `assets/images/profiles/.htaccess`)**: `is_uploaded_file()` check, 2 MB size cap, client extension allowlist, `finfo_file(FILEINFO_MIME_TYPE)` verification (`image/jpeg`, `image/png`, `image/webp` only), `getimagesize()` validation, randomized filenames (`profile_<id>_<hex>.<ext>`), and Apache `.htaccess` disabling PHP/script execution in `assets/images/profiles/`.
- **Directory & Redirect Protection**: `config/.htaccess` and `database/.htaccess` return `HTTP 403` on direct HTTP access; `resolveSafeLocalRedirect()` and `resolveSafePagesReturnTarget()` prevent open redirects and path traversal.

---

## 10. Important Project Directories

- `auth/` — Authentication, registration, identity selection, logout, session guard, and token-based recovery/verification pages.
- `config/` — `database.php`, `app.php` (shared auth/theme/navigation helpers), `favorites_helper.php`, `token_helper.php`, `.htaccess`.
- `database/` — `migrations.sql` (non-destructive `user_tokens` table DDL) and `.htaccess`.
- `pages/` — Dynamic PHP pages (`movies.php`, `movie.php`, `characters.php`, `character.php`, `comics.php`, `comic.php`, `universes.php`, `favorites.php`, `favorite_action.php`, `profile.php`, `search.php`, `contact.php`, `admin-messages.php`, `spider-verse.php`, `gallery.php`, `about.php`) and original `.html` reference pages.
- `assets/images/` — Organized media (`branding/`, `effects/`, `fonts/`, `characters/`, `movies/`, `comic/`, `Backgrounds/`, `Spider-Verse/`, `profiles/`).
- `css/` — `style.css` (dark Spider-Man theme, identity theme overrides, responsive breakpoints).

---

## 11. Local Installation Instructions

1. Install **XAMPP** with **Apache 2.4** and **PHP 8.3+**.
2. Place or clone the project at `G:\HTML Project Study\Spider-Man-Universe\Spider-Man-Universe-V.3` and configure Apache `DocumentRoot` to point to this directory.
3. Ensure the `fileinfo` PHP extension is enabled in `php.ini` (for secure avatar upload MIME checks).
4. Start Apache and MariaDB in XAMPP Control Panel.
5. Visit `http://localhost/index.php`.

---

## 12. Database Configuration Instructions

1. Connection settings are defined in `config/database.php`:
   - Host: `127.0.0.1`
   - Port: `3307` (MariaDB port, avoiding conflict with MySQL 8.0 on port `3306`)
   - Database: `spiderman_universe`
   - Charset: `utf8mb4`
2. Import the base `spiderman_universe` schema/data into MariaDB on port `3307`.
3. Run `database/migrations.sql` in phpMyAdmin or the MySQL CLI to ensure the `user_tokens` table exists without modifying existing tables.

---

## 13. Known Limitations

- **Missing Comic Cover Images (5 of 10 rows)**: The 5 displayed comics on `pages/comics.php` (`Amazing Fantasy #15`, `The Amazing Spider-Man #1`, `#2`, `#3`, `#14`) have genuine cover files in `assets/images/comic/`. The remaining 5 rows in `comics` (`The Amazing Spider-Man #50`, `The Amazing Spider-Man #300`, `Spider-Man 2099 #1`, `Ultimate Fallout #4`, `Spider-Gwen #1`) have `cover_image = NULL` because no cover image files exist for them in the project; search and detail pages render styled placeholders instead of broken images or unrelated character photos.
- **Missing Universe Banner Images**: All 5 rows in `universes` have `image = NULL`; `pages/universes.php` renders styled fallback universe banners and linked character avatars.
- **GD Extension Disabled**: PHP's `gd` extension is disabled in the current XAMPP `php.ini` (`gd=no`), so uploaded profile avatars are validated by `fileinfo` + `getimagesize()` and saved with randomized filenames rather than re-encoded via GD.
- **Responsive Viewport Coverage in Browser**: Headless browser visual verification inspected `1440x900`, `768x1024`, and `390x844` across `index.php`, `auth/login.php`, `auth/register.php`, `pages/movies.php`, `pages/characters.php`, and `pages/comics.php` (zero horizontal overflow, zero broken images, Bangers typography verified). Breakpoints `1920px`, `1366px`, `1024px`, `430px`, and `360px` rely on fluid CSS rules/media queries rather than individual browser screenshots.

---

## 14. Remaining Manual Configuration

1. **Administrator Account Promotion**: The existing database account (`Omar Taha`, `id = 1`) currently has `role_id = 2` (`user`). To access `pages/admin-messages.php`, promote an account intentionally via SQL (`UPDATE users SET role_id = 1 WHERE id = ...;`) or create a dedicated admin account.
2. **SMTP Mail Delivery**: `config/mail.php` and `.env.example` implement environment-driven SMTP delivery (`SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `APP_BASE_URL`) without hardcoded credentials; configure those environment variables to enable live email delivery for `auth/forgot-password.php` and `auth/verify-email.php`.
3. **Optional Media Assets**: Add genuine cover artwork for `The Amazing Spider-Man #50`, `#300`, `Spider-Man 2099 #1`, `Ultimate Fallout #4`, and `Spider-Gwen #1` in `assets/images/comic/` (and universe banners if desired) and update their respective database image paths.

---

## 15. Actual Test Results (Observed on Local XAMPP)

- **PHP Syntax Lint (`php -l`)**: Passed with `0` syntax errors across all **30** `.php` files.
- **HTTP Status, Assets, Favicons, Links & Zero-JS**:
  - Verified `HTTP 200` on `css/style.css` and all 6 CSS `url(...)` assets (`Bangers-Regular.ttf`, `spider-web.svg`, `login-bg.jpg`, `register-bg.jpg`, `spider-verse-bg.jpg`).
  - Verified `HTTP 200` with `PhpErr=False`, `0` broken images, `0` broken/missing favicons, `0` broken internal links, and `0` `<script>` tags across all 18 public/auth pages.
- **Visual & Responsive Browser Verification**:
  - Verified `index.php` (`1440x900`, `768x1024`, `390x844`), `auth/login.php` and `auth/register.php` (`1440x900`, `390x844`), and `pages/movies.php`, `pages/characters.php`, `pages/comics.php` (`1440x900`, `390x844`) with zero horizontal overflow, verified Bangers display typography, glassmorphism auth cards, proper aspect ratios, and clean face framing.
- **Access Control & Sensitive Paths**:
  - Unauthenticated requests to `pages/profile.php`, `pages/favorites.php`, and `pages/admin-messages.php` returned `HTTP 302` redirecting to `../auth/login.php?redirect=...`.
  - Direct requests to `/config/database.php`, `/database/migrations.sql`, and `/assets/images/profiles/.htaccess` returned `HTTP 403 Forbidden`.
- **End-to-End Authenticated & Security Flows**:
  - Registered test user → redirected to `choose-identity.php` → selected `Gwen Stacy` → confirmed `app-themed` class with contrast-guarded `--theme-accent: #7E57C2` and `--theme-accent-text: #FFFFFF` on `index.php`, and confirmed session persistence (`Welcome` + `Logout`) across `spider-verse.php`, `gallery.php`, and `about.php`.
  - Verified profile edit, circular avatar upload (and rejection of disguised `.php` payload), avatar preservation when no file is selected, favorite add/remove/duplicate prevention/cross-user isolation, and search grouped results.
  - Verified contact form submission and admin access control (`HTTP 403` for `role_id = 2`, `HTTP 200` + `Replied` status update for `role_id = 1`).
  - Verified `forgot-password.php` non-enumerating response, single-use SHA-256 `email_verification` token (updating `email_verified_at` and rejecting reuse), single-use SHA-256 `password_reset` token (updating `password_hash`, rejecting reuse, and logging in with the new password), and full session clearing on `logout.php`.
- **Database Integrity After Test Cleanup**: Verified `users=1`, `movies=10`, `characters=10`, `comics=10`, `universes=5`, `themes=5`, `roles=2`, `genres=8`, `user_tokens=0`, `contact_messages=0`, `user_favorite_movies=0`, `user_favorite_characters=0`.


## Final Master Implementation Pass (2026-12-20)

- **PHP/Session Light & Dark Mode**: Added root CSRF-protected `toggle-mode.php` and `getCurrentColorMode()` / `renderColorModeToggle()` in `config/app.php`. Mode persists in `$_SESSION['color_mode']` across pages and refreshes, including auth pages (`auth/login.php`, `auth/register.php`, `auth/choose-identity.php`, `auth/forgot-password.php`, `auth/reset-password.php`, `auth/verify-email.php`) and `pages/admin-messages.php` (403 view).
- **Enhanced Identity Themes**: Added `body.identity-peter`, `body.identity-miles`, `body.identity-gwen`, `body.identity-miguel`, and `body.identity-venom` rules in `css/style.css` so selecting or changing an identity visibly transforms accents, sidebar tint, active nav, headings, buttons, and card borders in both Dark Mode and Light Mode.
- **Restored V2 Spider-Web Timeline**: Added `#timeline` (`1962`, `2002`, `2018`, `2023`) to `index.php` with the exact V2 inline SVG `--web` (and dark-stroke `--web-light`) hover expansion effect (`scale(0.3) rotate(-25deg)` → `scale(1) rotate(0deg)`).
- **Logo Upgrade**: Updated sidebar logo caption to `UNIVERSE V3` in golden yellow (`#FFC928`) paired with Spider-Man Red (`#E62429`) and blue dimensional shadows (`#071B45` / `#1464C5`).
- **Native HTML5 Video & Audio Integration (Zero JS)**:
  - `assets/vido/auth-background.mp4` on auth pages (`autoplay muted loop playsinline`).
  - `assets/vido/home-feature-1.mp4`, `home-feature-2.mp4`, `home-feature-3.mp4` on `index.php`.
  - `assets/vido/movies-spotlight.mp4` on `pages/movies.php`.
  - `assets/vido/spider-verse-extra.mp4` on `pages/spider-verse.php`.
  - `assets/sound/[@download_it_bot mp3] LOSER - Tame Impala Spider-Man Bran.mp3` via native `<audio controls preload="metadata" loop>` in the global footer (`rawurlencode()` used for brackets/spaces). Note: browsers block autoplay with sound and native PHP pages reload audio between navigations without JavaScript.
- **Character & Movie CSS 3D Hover**: Added `.character-grid-3d`, `.character-card-3d`, and `.movie-card-3d` subtle hover transitions respecting `prefers-reduced-motion`.
- **Auth Overlay Fix**: Added `.auth-main` (`z-index: 2`) to `auth/login.php`, `auth/register.php`, `auth/choose-identity.php`, `auth/forgot-password.php`, `auth/reset-password.php`, `auth/verify-email.php`, and `pages/admin-messages.php` (403 view) so forms always render above `.auth-video-overlay` (`z-index: 1`).
- **Verified Results**:
  - `php -l`: 31/31 PHP files passed with `0` errors.
  - Zero JavaScript: `0` `<script>` tags found across all `.php` and `.html` files.
  - HTTP `200` checks: 27/27 passed (all core pages, 6 videos, soundtrack MP3, favicon, Bangers font, spider-web SVG).
  - End-to-end stateful HTTP flow checks: 30/30 passed (register, choose identity, `identity-gwen` persistence, Light Mode toggle & persistence across 8+ internal pages, spotlight & Spider-Verse videos, profile identity change to `identity-miguel`, favorites add/remove, global search, contact form insert, non-admin `403` on `admin-messages.php`, logout, re-login DB identity persistence, and full DB cleanup).
  - Visual browser screenshot verification for Light Mode and all breakpoints (`1440px`, `1024px`, `768px`, `390px`, `360px`) was not re-run in this final pass.
