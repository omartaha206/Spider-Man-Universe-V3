<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/app.php";

$authUser = getCurrentAuthUser($conn);
if ($authUser === null) {
    header("Location: ../auth/login.php?redirect=" . urlencode("../pages/profile.php"));
    exit;
}

$userId = (int) $authUser["id"];
$csrfToken = getCsrfToken();

// Preserve the exact permitted identities from auth/choose-identity.php.
$allowedIdentities = [
    "Peter Parker",
    "Miles Morales",
    "Gwen Stacy",
    "Miguel O'Hara",
    "Eddie Brock/Venom",
];
$identityPlaceholders = implode(",", array_fill(0, count($allowedIdentities), "?"));

$identitiesStmt = $conn->prepare(
    "SELECT id, name, real_name, alias, image
     FROM characters
     WHERE name IN ($identityPlaceholders)
     ORDER BY id ASC"
);
$identitiesStmt->execute($allowedIdentities);
$permittedIdentities = $identitiesStmt->fetchAll();

$permittedIdentityIds = [];
foreach ($permittedIdentities as $identityRow) {
    $permittedIdentityIds[(int) $identityRow["id"]] = $identityRow;
}

/**
 * Validate and store an uploaded profile image inside assets/images/profiles/.
 *
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function handleProfileImageUpload(array $file, int $userId, ?string $previousPath): array
{
    $errorCode = (int) ($file["error"] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ["ok" => true, "path" => $previousPath, "error" => null];
    }

    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return ["ok" => false, "path" => null, "error" => "Profile image exceeds the maximum allowed size of 2 MB."];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ["ok" => false, "path" => null, "error" => "File upload failed. Please try again."];
    }

    $tmpPath = (string) ($file["tmp_name"] ?? "");
    if ($tmpPath === "" || !is_uploaded_file($tmpPath)) {
        return ["ok" => false, "path" => null, "error" => "Invalid uploaded file."];
    }

    $maxFileBytes = 2 * 1024 * 1024;
    $actualSize = filesize($tmpPath);
    if ($actualSize === false || $actualSize <= 0 || $actualSize > $maxFileBytes) {
        return ["ok" => false, "path" => null, "error" => "Profile image must be between 1 byte and 2 MB."];
    }

    // Validate original extension only as an extra sanity check (never used for naming).
    $originalExt = strtolower(pathinfo((string) ($file["name"] ?? ""), PATHINFO_EXTENSION));
    $allowedClientExts = ["jpg", "jpeg", "png", "webp"];
    if ($originalExt !== "" && !in_array($originalExt, $allowedClientExts, true)) {
        return ["ok" => false, "path" => null, "error" => "Only JPG, JPEG, PNG, and WEBP images are allowed."];
    }

    // Validate actual MIME type from file contents via Fileinfo.
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo ? (string) finfo_file($finfo, $tmpPath) : "";
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimeMap = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];

    if (!isset($allowedMimeMap[$detectedMime])) {
        return ["ok" => false, "path" => null, "error" => "Invalid image format. Only JPG, JPEG, PNG, and WEBP files are accepted."];
    }

    // Confirm readable image dimensions and matching image type.
    $imageInfo = @getimagesize($tmpPath);
    $allowedImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if ($imageInfo === false || !in_array($imageInfo[2], $allowedImageTypes, true)) {
        return ["ok" => false, "path" => null, "error" => "The uploaded file is not a valid image."];
    }

    $uploadDir = __DIR__ . "/../assets/images/profiles";
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ["ok" => false, "path" => null, "error" => "Unable to prepare profile image storage."];
    }

    $safeExt = $allowedMimeMap[$detectedMime];
    $uniqueFilename = "profile_" . $userId . "_" . bin2hex(random_bytes(16)) . "." . $safeExt;
    $destinationPath = $uploadDir . "/" . $uniqueFilename;

    if (!move_uploaded_file($tmpPath, $destinationPath)) {
        return ["ok" => false, "path" => null, "error" => "Failed to save uploaded image."];
    }

    $newRelativePath = "assets/images/profiles/" . $uniqueFilename;

    // Clean up old custom uploaded profile image if it lives under assets/images/profiles/.
    $prevClean = ltrim(trim((string) ($previousPath ?? "")), "/\\");
    if (
        $prevClean !== "" &&
        str_starts_with($prevClean, "assets/images/profiles/") &&
        !str_contains($prevClean, "..") &&
        $prevClean !== $newRelativePath
    ) {
        $prevAbs = __DIR__ . "/../" . $prevClean;
        if (is_file($prevAbs)) {
            @unlink($prevAbs);
        }
    }

    return ["ok" => true, "path" => $newRelativePath, "error" => null];
}

// Fetch current authenticated user record.
$userStmt = $conn->prepare("
    SELECT
        u.id,
        u.username,
        u.email,
        u.profile_image,
        u.bio,
        u.spider_identity_id,
        u.email_verified_at,
        u.created_at,
        c.name AS identity_name,
        c.real_name AS identity_real_name,
        c.alias AS identity_alias,
        c.image AS identity_image
    FROM users u
    LEFT JOIN characters c ON c.id = u.spider_identity_id
    WHERE u.id = ?
    LIMIT 1
");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

$errors = [];
$flash = $_SESSION["profile_flash"] ?? null;
unset($_SESSION["profile_flash"]);

$formUsername = (string) ($user["username"] ?? "");
$formBio = (string) ($user["bio"] ?? "");
$formIdentityId = $user["spider_identity_id"] !== null ? (int) $user["spider_identity_id"] : null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCsrfToken($_POST["csrf_token"] ?? null)) {
        http_response_code(403);
        $errors[] = "Invalid security token. Please refresh the page and try again.";
    } else {
        $formUsername = trim((string) ($_POST["username"] ?? ""));
        $formBio = trim((string) ($_POST["bio"] ?? ""));
        $rawIdentity = trim((string) ($_POST["spider_identity_id"] ?? ""));

        if ($formUsername === "") {
            $errors[] = "Username is required.";
        } elseif (strlen($formUsername) < 3 || strlen($formUsername) > 50) {
            $errors[] = "Username must be between 3 and 50 characters.";
        } elseif (!preg_match('/^[A-Za-z0-9_.-]+$/', $formUsername)) {
            $errors[] = "Username may only contain letters, numbers, underscores, dots, and hyphens.";
        }

        if (mb_strlen($formBio) > 1000) {
            $errors[] = "Bio must be 1000 characters or fewer.";
        }

        if ($rawIdentity === "") {
            if ($user["spider_identity_id"] !== null) {
                $errors[] = "Please select a valid Spider-Man identity.";
            } else {
                $formIdentityId = null;
            }
        } else {
            $validatedIdentityId = filter_var($rawIdentity, FILTER_VALIDATE_INT, [
                "options" => ["min_range" => 1],
            ]);
            if ($validatedIdentityId === false || !isset($permittedIdentityIds[(int) $validatedIdentityId])) {
                $errors[] = "Selected Spider-Man identity is not permitted.";
            } else {
                $formIdentityId = (int) $validatedIdentityId;
            }
        }

        if (empty($errors)) {
            $dupStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1");
            $dupStmt->execute([$formUsername, $userId]);
            if ($dupStmt->fetch()) {
                $errors[] = "That username is already taken. Please choose another.";
            }
        }

        $newProfileImagePath = $user["profile_image"] ?? null;
        if (empty($errors) && isset($_FILES["profile_image"])) {
            $uploadResult = handleProfileImageUpload($_FILES["profile_image"], $userId, $newProfileImagePath);
            if (!$uploadResult["ok"]) {
                $errors[] = $uploadResult["error"] ?? "Image upload failed.";
            } else {
                $newProfileImagePath = $uploadResult["path"];
            }
        }

        if (empty($errors)) {
            try {
                $updateStmt = $conn->prepare("
                    UPDATE users
                    SET
                        username = ?,
                        bio = ?,
                        spider_identity_id = ?,
                        profile_image = ?
                    WHERE id = ?
                ");
                $updateStmt->execute([
                    $formUsername,
                    $formBio !== "" ? $formBio : null,
                    $formIdentityId,
                    $newProfileImagePath,
                    $userId,
                ]);

                $_SESSION["username"] = $formUsername;
                $_SESSION["profile_flash"] = [
                    "type" => "success",
                    "message" => "Your profile has been updated successfully.",
                ];

                header("Location: profile.php");
                exit;
            } catch (PDOException $e) {
                $errors[] = "Unable to update your profile right now. Please try again.";
            }
        }
    }
}

$favMoviesStmt = $conn->prepare("
    SELECT
        m.id,
        m.title,
        m.release_date,
        m.director,
        m.poster,
        m.movie_type
    FROM user_favorite_movies ufm
    INNER JOIN movies m ON m.id = ufm.movie_id
    WHERE ufm.user_id = ?
    ORDER BY ufm.created_at DESC, m.release_date ASC
");
$favMoviesStmt->execute([$userId]);
$favoriteMovies = $favMoviesStmt->fetchAll();
$favMoviesCount = count($favoriteMovies);

$favCharsStmt = $conn->prepare("
    SELECT
        c.id,
        c.name,
        c.real_name,
        c.alias,
        c.image,
        c.character_type
    FROM user_favorite_characters ufc
    INNER JOIN characters c ON c.id = ufc.character_id
    WHERE ufc.user_id = ?
    ORDER BY ufc.created_at DESC, c.id ASC
");
$favCharsStmt->execute([$userId]);
$favoriteCharacters = $favCharsStmt->fetchAll();
$favCharsCount = count($favoriteCharacters);

$activeTheme = getActiveUserTheme($conn, $authUser);
if (!empty($user["spider_identity_id"])) {
    $themeStmt = $conn->prepare("
        SELECT id, character_id, theme_name, primary_color, secondary_color, accent_color, background_color, text_color
        FROM themes
        WHERE character_id = ?
        LIMIT 1
    ");
    $themeStmt->execute([(int) $user["spider_identity_id"]]);
    $activeTheme = $themeStmt->fetch() ?: $activeTheme;
}

// Resolve display image: custom uploaded profile picture first, otherwise selected Spider identity image.
$customImageRel = ltrim(trim((string) ($user["profile_image"] ?? "")), "/\\");
$identityImageRel = ltrim(trim((string) ($user["identity_image"] ?? "")), "/\\");
$displayImageRel = null;
$isCustomAvatar = false;

if ($customImageRel !== "" && !str_contains($customImageRel, "..") && is_file(__DIR__ . "/../" . $customImageRel)) {
    $displayImageRel = $customImageRel;
    $isCustomAvatar = true;
} elseif ($identityImageRel !== "" && !str_contains($identityImageRel, "..") && is_file(__DIR__ . "/../" . $identityImageRel)) {
    $displayImageRel = $identityImageRel;
}

$createdAtRaw = (string) ($user["created_at"] ?? "");
$createdAtFormatted = $createdAtRaw !== "" ? date("F j, Y", strtotime($createdAtRaw)) : "Unknown";

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="View and manage your Spider-Man Universe V3 user profile.">
    <title>My Profile | Spider-Man Universe V3</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" href="../assets/images/branding/favicon.png">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body<?php echo buildBodyThemeAttributes($activeTheme); ?>>
    <a class="visually-hidden-focusable" href="#main-content">Skip to main content</a>

    <?php renderSidebar("profile", "../", $authUser); ?>

    <div class="site-shell profile-page">
        <?php renderTopbar("../", $authUser, "", $activeTheme); ?>

        <main id="main-content">
            <section class="hero profile-page__hero" aria-labelledby="profile-hero-title">
                <img class="hero__background" src="../assets/images/Backgrounds/imge-spider3.jpg" alt="" aria-hidden="true">
                <div class="hero__content">
                    <p class="hero__eyebrow">Spider-Man Identity &amp; Account</p>
                    <h1 id="profile-hero-title">MY PROFILE</h1>
                    <p class="hero__description">Manage your Spider-Man Universe identity, profile details, and personal bio.</p>
                    <div class="hero__actions">
                        <a class="btn btn-primary" href="#edit-profile">Edit Profile</a>
                        <a class="btn btn-outline-light" href="favorites.php">View Favorites</a>
                    </div>
                </div>
            </section>

            <section class="content-section" id="profile-overview" aria-labelledby="profile-overview-title">
                <h2 id="profile-overview-title">Profile Overview</h2>

                <?php if (is_array($flash) && !empty($flash["message"])): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($flash["type"] ?? "info", ENT_QUOTES, "UTF-8"); ?> mt-3" role="status">
                        <?php echo htmlspecialchars($flash["message"], ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger mt-3" role="alert">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err, ENT_QUOTES, "UTF-8"); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="row g-4 mt-1">
                    <div class="col-12 col-lg-5">
                        <article class="card h-100 bg-dark border-secondary text-light profile-page__card">
                            <div class="card-body d-flex flex-column align-items-center text-center p-4">
                                <div class="profile-page__avatar-frame mb-3">
                                    <?php if ($displayImageRel !== null): ?>
                                        <img
                                            class="profile-page__avatar-img"
                                            src="../<?php echo htmlspecialchars($displayImageRel, ENT_QUOTES, "UTF-8"); ?>"
                                            alt="<?php echo htmlspecialchars($user["username"] . " profile picture", ENT_QUOTES, "UTF-8"); ?>"
                                            width="168"
                                            height="168"
                                            decoding="async"
                                        >
                                    <?php else: ?>
                                        <div class="profile-page__avatar-placeholder">
                                            <span><?php echo htmlspecialchars(strtoupper(substr($user["username"], 0, 1)), ENT_QUOTES, "UTF-8"); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h3 class="h4 mb-1"><?php echo htmlspecialchars($user["username"], ENT_QUOTES, "UTF-8"); ?></h3>
                                <p class="text-secondary small mb-2"><?php echo htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8"); ?></p>
                                <?php if (!empty($user["email_verified_at"])): ?>
                                    <span class="badge bg-success mb-2">Email Verified</span>
                                <?php else: ?>
                                    <div class="mb-2">
                                        <span class="badge bg-secondary">Email Unverified</span>
                                        <a href="../auth/verify-email.php" class="small text-light ms-1">Verify</a>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($user["identity_name"])): ?>
                                    <span class="badge bg-danger profile-page__identity-badge mb-3">
                                        Identity: <?php echo htmlspecialchars($user["identity_name"], ENT_QUOTES, "UTF-8"); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary mb-3">No Identity Selected</span>
                                <?php endif; ?>

                                <?php if (!$isCustomAvatar && $displayImageRel !== null): ?>
                                    <p class="small text-secondary mb-3">Showing your Spider-Man identity avatar. Upload a custom image below to personalize it.</p>
                                <?php endif; ?>

                                <div class="w-100 text-start border-top border-secondary pt-3 mt-auto">
                                    <p class="small text-secondary mb-2">
                                        <strong class="text-light">Bio:</strong><br>
                                        <?php if (!empty($user["bio"])): ?>
                                            <?php echo nl2br(htmlspecialchars($user["bio"], ENT_QUOTES, "UTF-8")); ?>
                                        <?php else: ?>
                                            No bio added yet.
                                        <?php endif; ?>
                                    </p>

                                    <p class="small text-secondary mb-2">
                                        <strong class="text-light">Spider-Man Identity:</strong>
                                        <?php if (!empty($user["identity_name"])): ?>
                                            <?php echo htmlspecialchars($user["identity_name"], ENT_QUOTES, "UTF-8"); ?>
                                            <?php if (!empty($user["identity_alias"])): ?>
                                                (<?php echo htmlspecialchars($user["identity_alias"], ENT_QUOTES, "UTF-8"); ?>)
                                            <?php endif; ?>
                                        <?php else: ?>
                                            Not selected yet
                                        <?php endif; ?>
                                    </p>

                                    <p class="small text-secondary mb-3">
                                        <strong class="text-light">Member Since:</strong>
                                        <?php echo htmlspecialchars($createdAtFormatted, ENT_QUOTES, "UTF-8"); ?>
                                    </p>

                                    <?php if ($activeTheme !== null): ?>
                                        <div class="small text-secondary mb-3 d-flex align-items-center justify-content-between gap-2">
                                            <div>
                                                <strong class="text-light">Active Theme:</strong>
                                                <?php echo htmlspecialchars($activeTheme["theme_name"], ENT_QUOTES, "UTF-8"); ?>
                                            </div>
                                            <div class="d-flex gap-1" aria-label="Theme color palette">
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($activeTheme["primary_color"], "#E62429"), ENT_QUOTES, "UTF-8"); ?>;" title="Primary color"></span>
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($activeTheme["secondary_color"], "#1677FF"), ENT_QUOTES, "UTF-8"); ?>;" title="Secondary color"></span>
                                                <span class="theme-swatch" style="background: <?php echo htmlspecialchars(sanitizeHexColor($activeTheme["accent_color"], "#FFFFFF"), ENT_QUOTES, "UTF-8"); ?>;" title="Accent color"></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="row g-2">
                                        <div class="col-6">
                                            <a href="#profile-favorite-movies" class="profile-page__stat text-decoration-none">
                                                <span class="profile-page__stat-value"><?php echo $favMoviesCount; ?></span>
                                                <span class="profile-page__stat-label">Favorite Movies</span>
                                            </a>
                                        </div>
                                        <div class="col-6">
                                            <a href="#profile-favorite-characters" class="profile-page__stat text-decoration-none">
                                                <span class="profile-page__stat-value"><?php echo $favCharsCount; ?></span>
                                                <span class="profile-page__stat-label">Favorite Characters</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="col-12 col-lg-7" id="edit-profile">
                        <article class="card h-100 bg-dark border-secondary text-light profile-page__card">
                            <div class="card-body p-4">
                                <h3 class="h4 mb-3">Edit Profile</h3>

                                <form method="post" action="profile.php" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">

                                    <div class="mb-3">
                                        <label for="profile-username" class="form-label">Username</label>
                                        <input
                                            type="text"
                                            class="form-control profile-page__input"
                                            id="profile-username"
                                            name="username"
                                            value="<?php echo htmlspecialchars($formUsername, ENT_QUOTES, "UTF-8"); ?>"
                                            minlength="3"
                                            maxlength="50"
                                            required
                                        >
                                    </div>

                                    <div class="mb-3">
                                        <label for="profile-email" class="form-label">Email Address</label>
                                        <input
                                            type="email"
                                            class="form-control profile-page__input"
                                            id="profile-email"
                                            value="<?php echo htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8"); ?>"
                                            disabled
                                            readonly
                                        >
                                        <div class="form-text text-secondary">Email address cannot be changed from this form.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="profile-identity" class="form-label">Spider-Man Identity</label>
                                        <select class="form-select profile-page__input" id="profile-identity" name="spider_identity_id">
                                            <?php if ($formIdentityId === null): ?>
                                                <option value="">-- Choose Your Spider-Man Identity --</option>
                                            <?php endif; ?>
                                            <?php foreach ($permittedIdentities as $identity): ?>
                                                <option
                                                    value="<?php echo (int) $identity["id"]; ?>"
                                                    <?php echo $formIdentityId === (int) $identity["id"] ? "selected" : ""; ?>
                                                >
                                                    <?php echo htmlspecialchars($identity["name"], ENT_QUOTES, "UTF-8"); ?>
                                                    <?php if (!empty($identity["alias"])): ?>
                                                        (<?php echo htmlspecialchars($identity["alias"], ENT_QUOTES, "UTF-8"); ?>)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="profile-bio" class="form-label">Bio</label>
                                        <textarea
                                            class="form-control profile-page__input"
                                            id="profile-bio"
                                            name="bio"
                                            rows="4"
                                            maxlength="1000"
                                            placeholder="Tell the Spider-Verse a bit about yourself..."
                                        ><?php echo htmlspecialchars($formBio, ENT_QUOTES, "UTF-8"); ?></textarea>
                                    </div>

                                    <div class="mb-4">
                                        <label for="profile-image" class="form-label">Profile Picture</label>
                                        <input
                                            type="file"
                                            class="form-control profile-page__input"
                                            id="profile-image"
                                            name="profile_image"
                                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        >
                                        <div class="form-text text-secondary">Allowed formats: JPG, JPEG, PNG, WEBP (max 2 MB). Leave empty to keep your current picture.</div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Save Profile Changes</button>
                                </form>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="content-section" id="profile-favorite-movies" aria-labelledby="profile-fav-movies-title">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 id="profile-fav-movies-title">My Favorite Movies (<?php echo $favMoviesCount; ?>)</h2>
                    <a class="btn btn-outline-light btn-sm" href="movies.php">Explore Movies</a>
                </div>

                <?php if (empty($favoriteMovies)): ?>
                    <div class="card bg-dark border-secondary text-light mt-3 search-page__status">
                        <div class="card-body">
                            <p class="text-secondary mb-2">You have not added any favorite movies yet.</p>
                            <a class="btn btn-outline-light btn-sm" href="movies.php">Browse Movies</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">
                        <?php foreach ($favoriteMovies as $movie): ?>
                            <?php
                            $posterPath = resolveSafeAssetPath($movie["poster"] ?? null);
                            $releaseYear = !empty($movie["release_date"]) ? date("Y", strtotime($movie["release_date"])) : "Unknown";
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
                                        <h3 class="card-title h5">
                                            <a href="movie.php?id=<?php echo (int) $movie["id"]; ?>" class="text-light text-decoration-none">
                                                <?php echo htmlspecialchars($movie["title"], ENT_QUOTES, "UTF-8"); ?>
                                            </a>
                                        </h3>
                                        <p class="card-text text-secondary small mb-3">
                                            <?php echo htmlspecialchars($releaseYear, ENT_QUOTES, "UTF-8"); ?>
                                            <?php if (!empty($movie["director"])): ?>
                                                &middot; <?php echo htmlspecialchars($movie["director"], ENT_QUOTES, "UTF-8"); ?>
                                            <?php endif; ?>
                                        </p>
                                        <form method="post" action="favorite_action.php" class="mt-auto">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="item_type" value="movie">
                                            <input type="hidden" name="item_id" value="<?php echo (int) $movie["id"]; ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="return_to" value="profile.php#profile-favorite-movies">
                                            <button type="submit" class="btn btn-danger btn-sm w-100">Remove from Favorites</button>
                                        </form>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="content-section" id="profile-favorite-characters" aria-labelledby="profile-fav-chars-title">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 id="profile-fav-chars-title">My Favorite Characters (<?php echo $favCharsCount; ?>)</h2>
                    <a class="btn btn-outline-light btn-sm" href="characters.php">Explore Characters</a>
                </div>

                <?php if (empty($favoriteCharacters)): ?>
                    <div class="card bg-dark border-secondary text-light mt-3 search-page__status">
                        <div class="card-body">
                            <p class="text-secondary mb-2">You have not added any favorite characters yet.</p>
                            <a class="btn btn-outline-light btn-sm" href="characters.php">Browse Characters</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-4 mt-1">
                        <?php foreach ($favoriteCharacters as $character): ?>
                            <?php $charImgPath = resolveSafeAssetPath($character["image"] ?? null); ?>
                            <div class="col">
                                <article class="card h-100 bg-dark border-secondary text-light search-page__card">
                                    <div class="search-page__media-frame">
                                        <?php if ($charImgPath !== null): ?>
                                            <img
                                                class="card-img-top search-page__media-img"
                                                src="../<?php echo htmlspecialchars($charImgPath, ENT_QUOTES, "UTF-8"); ?>"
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
                                        <h3 class="card-title h5">
                                            <a href="character.php?id=<?php echo (int) $character["id"]; ?>" class="text-light text-decoration-none">
                                                <?php echo htmlspecialchars($character["name"], ENT_QUOTES, "UTF-8"); ?>
                                            </a>
                                        </h3>
                                        <p class="card-text text-secondary small mb-3">
                                            <?php echo htmlspecialchars($character["alias"] ?? $character["real_name"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                                        </p>
                                        <form method="post" action="favorite_action.php" class="mt-auto">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8"); ?>">
                                            <input type="hidden" name="item_type" value="character">
                                            <input type="hidden" name="item_id" value="<?php echo (int) $character["id"]; ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="return_to" value="profile.php#profile-favorite-characters">
                                            <button type="submit" class="btn btn-danger btn-sm w-100">Remove from Favorites</button>
                                        </form>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>

        <?php renderFooter("../", "profile"); ?>
    </div>
</body>
</html>
