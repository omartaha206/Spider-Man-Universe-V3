<?php

require_once __DIR__ . "/favorites_helper.php";

/**
 * Fetch and cache the currently authenticated active user with their role.
 */
function getCurrentAuthUser(PDO $conn): ?array
{
    static $loaded = false;
    static $cachedUser = null;

    ensureSessionStarted();

    if ($loaded) {
        return $cachedUser;
    }

    $loaded = true;

    if (!isset($_SESSION["user_id"])) {
        return null;
    }

    $userId = filter_var($_SESSION["user_id"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1],
    ]);

    if ($userId === false) {
        $_SESSION = [];
        return null;
    }

    $stmt = $conn->prepare("
        SELECT
            u.id,
            u.username,
            u.email,
            u.role_id,
            u.spider_identity_id,
            u.profile_image,
            u.is_active,
            r.role_name
        FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $userId]);
    $user = $stmt->fetch();

    if (!$user || (int) ($user["is_active"] ?? 0) !== 1) {
        $_SESSION = [];
        return null;
    }

    $_SESSION["username"] = $user["username"];
    $_SESSION["role_name"] = $user["role_name"];
    $cachedUser = $user;

    return $cachedUser;
}

/**
 * Check whether the given authenticated user holds the admin role.
 */
function isUserAdmin(?array $authUser): bool
{
    return $authUser !== null && ($authUser["role_name"] ?? "") === "admin";
}

/**
 * Fetch the active theme record for the authenticated user's Spider-Man identity.
 */
function getActiveUserTheme(PDO $conn, ?array $authUser): ?array
{
    if ($authUser === null || empty($authUser["spider_identity_id"])) {
        return null;
    }

    $stmt = $conn->prepare("
        SELECT
            id,
            character_id,
            theme_name,
            primary_color,
            secondary_color,
            accent_color,
            background_color,
            text_color
        FROM themes
        WHERE character_id = ?
        LIMIT 1
    ");
    $stmt->execute([(int) $authUser["spider_identity_id"]]);
    $theme = $stmt->fetch();

    return $theme ?: null;
}

/**
 * Validate a CSS hex color string.
 */
function sanitizeHexColor(?string $color, string $fallback): string
{
    $trimmed = trim((string) ($color ?? ""));
    return preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) ? $trimmed : $fallback;
}

/**
 * Compute W3C relative luminance (0.0 to 1.0) for a 6-digit hex color.
 */
function getHexLuminance(string $hex): float
{
    $clean = ltrim($hex, "#");
    $r = hexdec(substr($clean, 0, 2)) / 255;
    $g = hexdec(substr($clean, 2, 2)) / 255;
    $b = hexdec(substr($clean, 4, 2)) / 255;

    $toLinear = static function (float $c): float {
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };

    return 0.2126 * $toLinear($r) + 0.7152 * $toLinear($g) + 0.0722 * $toLinear($b);
}

/**
 * Convert a 6-digit hex color to an rgba() string with bounded alpha.
 */
function hexToRgba(string $hex, float $alpha): string
{
    $clean = ltrim($hex, "#");
    $r = hexdec(substr($clean, 0, 2));
    $g = hexdec(substr($clean, 2, 2));
    $b = hexdec(substr($clean, 4, 2));
    $clampedAlpha = max(0.0, min(1.0, $alpha));

    return sprintf("rgba(%d, %d, %d, %.2f)", $r, $g, $b, $clampedAlpha);
}

/**
 * Build safe inline CSS custom properties from a themes table row with contrast guards.
 */
function buildThemeStyleAttribute(?array $theme): string
{
    if ($theme === null) {
        return "";
    }

    $rawPrimary = sanitizeHexColor($theme["primary_color"] ?? null, "#E62429");
    $rawSecondary = sanitizeHexColor($theme["secondary_color"] ?? null, "#1677FF");
    $rawAccent = sanitizeHexColor($theme["accent_color"] ?? null, "#FFFFFF");

    // Pick a visible primary accent for dark surfaces (avoid near-black #050505/#111111 or near-white #F5F5F5).
    $themeAccent = $rawPrimary;
    $primaryLum = getHexLuminance($rawPrimary);
    if ($primaryLum < 0.04) {
        $themeAccent = getHexLuminance($rawSecondary) >= 0.04 && getHexLuminance($rawSecondary) <= 0.8 ? $rawSecondary : "#E62429";
    } elseif ($primaryLum > 0.75) {
        $themeAccent = getHexLuminance($rawAccent) >= 0.04 && getHexLuminance($rawAccent) <= 0.75 ? $rawAccent : $rawSecondary;
    }

    $themeSecondary = getHexLuminance($rawSecondary) >= 0.04 ? $rawSecondary : "#1677FF";
    $themeHighlight = getHexLuminance($rawAccent) >= 0.06 ? $rawAccent : $themeAccent;
    $accentTextColor = getHexLuminance($themeAccent) > 0.42 ? "#080B14" : "#FFFFFF";

    return sprintf(
        ' style="--identity-primary: %s; --identity-secondary: %s; --identity-accent: %s; --theme-accent: %s; --theme-accent-text: %s; --theme-secondary: %s; --theme-highlight: %s; --theme-accent-soft: %s;"',
        htmlspecialchars($rawPrimary, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($rawSecondary, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($rawAccent, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($themeAccent, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($accentTextColor, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($themeSecondary, ENT_QUOTES, "UTF-8"),
        htmlspecialchars($themeHighlight, ENT_QUOTES, "UTF-8"),
        htmlspecialchars(hexToRgba($themeAccent, 0.16), ENT_QUOTES, "UTF-8")
    );
}

/**
 * Return the active color mode stored in the PHP session ('dark' or 'light').
 */
function getCurrentColorMode(): string
{
    ensureSessionStarted();
    return (($_SESSION["color_mode"] ?? "dark") === "light") ? "light" : "dark";
}

/**
 * Map a themes table row to a stable CSS identity slug.
 */
function getIdentitySlug(?array $theme): string
{
    if ($theme === null) {
        return "";
    }

    $name = strtolower(trim((string) ($theme["theme_name"] ?? "")));
    if (str_contains($name, "peter")) {
        return "peter";
    }
    if (str_contains($name, "miles")) {
        return "miles";
    }
    if (str_contains($name, "gwen")) {
        return "gwen";
    }
    if (str_contains($name, "miguel")) {
        return "miguel";
    }
    if (str_contains($name, "venom") || str_contains($name, "eddie")) {
        return "venom";
    }

    return "";
}

/**
 * Build class + inline CSS variables for <body> with color mode and identity theme.
 */
function buildBodyThemeAttributes(?array $theme, string $extraClasses = ""): string
{
    $mode = getCurrentColorMode();
    $identitySlug = getIdentitySlug($theme);

    $parts = [];
    if ($extraClasses !== "") {
        $parts[] = $extraClasses;
    }
    $parts[] = "theme-" . $mode;
    if ($theme !== null) {
        $parts[] = "app-themed";
        if ($identitySlug !== "") {
            $parts[] = "identity-" . $identitySlug;
        }
    }

    $classAttr = ' class="' . htmlspecialchars(implode(" ", $parts), ENT_QUOTES, "UTF-8") . '"';

    return $classAttr . buildThemeStyleAttribute($theme);
}

/**
 * Render the server-side Light/Dark mode toggle form (zero JavaScript).
 */
function renderColorModeToggle(string $basePrefix, string $extraClass = ""): void
{
    $currentMode = getCurrentColorMode();
    $nextMode = $currentMode === "dark" ? "light" : "dark";
    $csrfToken = getCsrfToken();
    $requestUri = (string) ($_SERVER["REQUEST_URI"] ?? "/index.php");
    if ($requestUri === "" || !str_starts_with($requestUri, "/") || str_starts_with($requestUri, "//")) {
        $requestUri = "/index.php";
    }
    $label = $currentMode === "dark" ? "Light Mode" : "Dark Mode";
    $icon = $currentMode === "dark" ? "☀" : "☾";
    ?>
    <form method="post" action="<?php echo htmlspecialchars($basePrefix . "toggle-mode.php", ENT_QUOTES, "UTF-8"); ?>" class="mode-toggle-form <?php echo htmlspecialchars($extraClass, ENT_QUOTES, "UTF-8"); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
        <input type="hidden" name="mode" value="<?php echo htmlspecialchars($nextMode, ENT_QUOTES, "UTF-8"); ?>">
        <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($requestUri, ENT_QUOTES, "UTF-8"); ?>">
        <button type="submit" class="btn mode-toggle-btn" title="Switch to <?php echo htmlspecialchars($label, ENT_QUOTES, "UTF-8"); ?>" aria-label="Switch to <?php echo htmlspecialchars($label, ENT_QUOTES, "UTF-8"); ?>">
            <span aria-hidden="true"><?php echo $icon; ?></span>
            <span><?php echo htmlspecialchars($label, ENT_QUOTES, "UTF-8"); ?></span>
        </button>
    </form>
    <?php
}

/**
 * Resolve a safe relative project asset path if the file exists on disk.
 */
function resolveSafeAssetPath(?string $path): ?string
{
    $cleanPath = ltrim(trim((string) ($path ?? "")), "/\\");
    if ($cleanPath === "" || str_contains($cleanPath, "..")) {
        return null;
    }

    $projectRoot = dirname(__DIR__);
    return is_file($projectRoot . "/" . $cleanPath) ? $cleanPath : null;
}

/**
 * Validate a safe external HTTP/HTTPS URL (for example, movie trailer links).
 */
function resolveSafeExternalUrl(?string $url): ?string
{
    $trimmed = trim((string) ($url ?? ""));
    if ($trimmed === "" || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return null;
    }

    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
    return in_array($scheme, ["http", "https"], true) ? $trimmed : null;
}

/**
 * Render the fixed sidebar navigation consistently across PHP pages.
 */
function renderSidebar(string $activeKey, string $basePrefix, ?array $authUser): void
{
    $isLoggedIn = $authUser !== null;
    $isAdmin = isUserAdmin($authUser);

    $items = [
        ["key" => "home", "label" => "Home", "href" => $basePrefix . "index.php#home"],
        ["key" => "movies", "label" => "Movies", "href" => $basePrefix . "pages/movies.php"],
        ["key" => "characters", "label" => "Characters", "href" => $basePrefix . "pages/characters.php"],
        ["key" => "spider-verse", "label" => "Spider-Verse", "href" => $basePrefix . "pages/spider-verse.php"],
        ["key" => "universes", "label" => "Universes", "href" => $basePrefix . "pages/universes.php"],
        ["key" => "comics", "label" => "Comics", "href" => $basePrefix . "pages/comics.php#latest-comics"],
        ["key" => "favorites", "label" => "Favorites", "href" => $basePrefix . "pages/favorites.php"],
        ["key" => "contact", "label" => "Contact", "href" => $basePrefix . "pages/contact.php"],
        ["key" => "gallery", "label" => "Gallery", "href" => $basePrefix . "pages/gallery.php"],
        ["key" => "about", "label" => "About", "href" => $basePrefix . "pages/about.php"],
    ];

    if ($isLoggedIn) {
        array_splice($items, 7, 0, [[
            "key" => "profile",
            "label" => "Profile",
            "href" => $basePrefix . "pages/profile.php",
        ]]);
    }

    if ($isAdmin) {
        $items[] = [
            "key" => "admin-messages",
            "label" => "Messages (Admin)",
            "href" => $basePrefix . "pages/admin-messages.php",
        ];
    }
    ?>
    <aside class="sidebar" aria-label="Sidebar">
        <div class="sidebar__brand" aria-label="Spider-Man Universe V3 logo">
            <span class="sidebar__brand-name">SPIDER-MAN</span>
            <span class="sidebar__brand-caption">UNIVERSE V3</span>
        </div>

        <nav class="sidebar__navigation" aria-label="Main navigation">
            <ul class="nav flex-column">
                <?php foreach ($items as $item): ?>
                    <li class="nav-item">
                        <a
                            class="nav-link"
                            href="<?php echo htmlspecialchars($item["href"], ENT_QUOTES, "UTF-8"); ?>"
                            <?php echo $item["key"] === $activeKey ? ' aria-current="page"' : ""; ?>
                        ><?php echo htmlspecialchars($item["label"], ENT_QUOTES, "UTF-8"); ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </aside>
    <?php
}

/**
 * Render the sticky topbar with global search and authentication controls.
 */
function renderTopbar(string $basePrefix, ?array $authUser, string $searchValue = "", ?array $activeTheme = null): void
{
    $isLoggedIn = $authUser !== null;
    $username = $isLoggedIn ? (string) $authUser["username"] : "";
    $searchAction = $basePrefix . "pages/search.php";
    ?>
    <header class="topbar<?php echo $activeTheme !== null ? " topbar--themed" : ""; ?>">
        <a class="topbar__site-name" href="<?php echo htmlspecialchars($basePrefix . "index.php#home", ENT_QUOTES, "UTF-8"); ?>">
            Spider-Man Universe
        </a>

        <form class="topbar__search" role="search" action="<?php echo htmlspecialchars($searchAction, ENT_QUOTES, "UTF-8"); ?>" method="get">
            <label class="visually-hidden" for="site-search">Search the Spider-Man Universe</label>
            <input
                class="form-control"
                id="site-search"
                name="q"
                type="search"
                value="<?php echo htmlspecialchars($searchValue, ENT_QUOTES, "UTF-8"); ?>"
                placeholder="Search the universe"
                autocomplete="off"
            >
            <button class="btn" type="submit">Search</button>
        </form>

        <div class="topbar__auth">
            <?php renderColorModeToggle($basePrefix); ?>
            <?php if ($isLoggedIn): ?>
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/profile.php", ENT_QUOTES, "UTF-8"); ?>" class="topbar__welcome text-decoration-none">
                    Welcome, <?php echo htmlspecialchars($username, ENT_QUOTES, "UTF-8"); ?>
                </a>
                <?php if ($activeTheme !== null): ?>
                    <span class="topbar__theme-pill" title="Active Identity Theme">
                        <?php echo htmlspecialchars($activeTheme["theme_name"], ENT_QUOTES, "UTF-8"); ?>
                    </span>
                <?php endif; ?>
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/profile.php", ENT_QUOTES, "UTF-8"); ?>" class="btn btn-outline-light">
                    Profile
                </a>
                <a href="<?php echo htmlspecialchars($basePrefix . "auth/logout.php", ENT_QUOTES, "UTF-8"); ?>" class="btn btn-outline-light">
                    Logout
                </a>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($basePrefix . "auth/login.php", ENT_QUOTES, "UTF-8"); ?>" class="btn btn-outline-light">
                    Login
                </a>
                <a href="<?php echo htmlspecialchars($basePrefix . "auth/register.php", ENT_QUOTES, "UTF-8"); ?>" class="btn btn-primary">
                    Register
                </a>
            <?php endif; ?>
        </div>
    </header>
    <?php
}

/**
 * Render the global background soundtrack player (native HTML5 audio, zero JavaScript).
 */
function renderAudioPlayer(string $basePrefix, string $extraClass = ""): void
{
    $audioSrc = $basePrefix . "assets/sound/" . rawurlencode("[@download_it_bot mp3] LOSER - Tame Impala Spider-Man Bran.mp3");
    $classes = trim("site-audio-player " . $extraClass);
    ?>
    <div class="<?php echo htmlspecialchars($classes, ENT_QUOTES, "UTF-8"); ?>" aria-label="Global background soundtrack player">
        <div class="site-audio-player__meta">
            <span class="site-audio-player__eyebrow">Soundtrack</span>
            <span class="site-audio-player__track">LOSER &mdash; Tame Impala (Spider-Man: Brand New Day)</span>
        </div>
        <audio class="site-audio-player__control" controls preload="metadata" loop aria-label="Background music: LOSER by Tame Impala">
            <source src="<?php echo htmlspecialchars($audioSrc, ENT_QUOTES, "UTF-8"); ?>" type="audio/mpeg">
            Your browser does not support HTML5 audio playback.
        </audio>
    </div>
    <?php
}

/**
 * Render the consistent site footer across PHP pages.
 */
function renderFooter(string $basePrefix, string $activeKey = ""): void
{
    ?>
    <footer class="site-footer">
        <div class="site-footer__brand">
            <p class="site-footer__title">Spider-Man Universe V3</p>
            <nav aria-label="Footer navigation">
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/universes.php", ENT_QUOTES, "UTF-8"); ?>"<?php echo $activeKey === "universes" ? ' aria-current="page"' : ""; ?>>Universes</a>
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/contact.php", ENT_QUOTES, "UTF-8"); ?>"<?php echo $activeKey === "contact" ? ' aria-current="page"' : ""; ?>>Contact</a>
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/about.php", ENT_QUOTES, "UTF-8"); ?>"<?php echo $activeKey === "about" ? ' aria-current="page"' : ""; ?>>About</a>
                <a href="<?php echo htmlspecialchars($basePrefix . "pages/gallery.php", ENT_QUOTES, "UTF-8"); ?>"<?php echo $activeKey === "gallery" ? ' aria-current="page"' : ""; ?>>Gallery</a>
            </nav>
        </div>

        <?php renderAudioPlayer($basePrefix); ?>
    </footer>
    <?php
}
