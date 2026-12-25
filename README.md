# Spider-Man Universe V3 🕷️

A database-driven Spider-Man fan platform built as an independent university final-term project. The application brings movies, characters, comics, multiverse worlds, user profiles, favorites, and contact messaging together in one place.

## Overview

Spider-Man Universe V3 combines a responsive frontend with PHP server-side functionality and a relational MariaDB/MySQL database. It includes account registration and login, identity-based visual themes, content browsing, global search, favorites, profile management, and an administrator area for contact messages.

> **Project status:** This is a locally runnable academic project. No public live demo is currently provided.

## Features

### Explore the Spider-Man universe
- Browse Spider-Man movies, characters, comic issues, and multiverse worlds.
- Open dedicated detail pages for supported movies, characters, and comics.
- Search across movies, characters, and comics from one search field.
- Explore the Spider-Verse section and image gallery.

### Accounts and personalization
- User registration, login, and logout.
- Spider-Man identity selection and identity-based color themes.
- Light and dark modes stored using PHP sessions.
- User profile with editable details and profile avatar upload.
- Add and remove favorite movies and characters.

### Contact and administration
- Contact form with server-side validation.
- Role-protected administrator page for reviewing contact messages and updating their status.
- Password-reset and email-verification flows using expiring, single-use tokens. Actual email delivery requires SMTP configuration.

### Interface
- Responsive layout built with HTML5, CSS3, and Bootstrap.
- HTML5 video and audio controls where media assets are available.
- Server-rendered interactions; the Light/Dark mode switch does not require JavaScript.

## Technology Stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, Bootstrap 5.3.9 |
| Backend | Native PHP 8.3 |
| Database access | PDO |
| Database | MariaDB / MySQL |
| Local environment | XAMPP (Apache + MariaDB) |
| Version control | Git and GitHub |

## Project Structure

```text
Spider-Man-Universe-V3/
├── assets/          # Images, branding, videos, and other media
├── auth/            # Registration, login, logout, identity, and token flows
├── config/          # Database connection and shared application helpers
├── css/             # Main stylesheet and theme styling
├── database/        # Database migrations and access protection
├── pages/           # Movies, characters, comics, profile, search, and more
├── .env.example     # Example SMTP environment configuration
├── .gitignore
├── index.php        # Application homepage
├── index.html       # Original/static homepage file
├── toggle-mode.php  # PHP session-based theme mode switch
├── README.md
└── PROJECT_FINAL_REPORT.md
```

## Run Locally (Windows + XAMPP)

### 1. Install the prerequisites

Install:
- XAMPP with Apache and MariaDB.
- PHP 8.3 or later.
- A browser and Git (or download the repository as a ZIP).

Make sure the PHP extensions used by the application are enabled, especially `pdo_mysql`, `fileinfo`, `session`, and `openssl`.

### 2. Download the project

Clone the repository into XAMPP's `htdocs` directory:

```bash
cd C:\\xampp\\htdocs
git clone https://github.com/omartaha206/Spider-Man-Universe-V3.git
```

Or download the ZIP from GitHub and extract it into:

```text
C:\\xampp\\htdocs\\Spider-Man-Universe-V3
```

### 3. Configure the database connection

Open:

```text
config/database.php
```

The committed local-development defaults are:

| Setting | Default |
|---|---|
| Host | `127.0.0.1` |
| Port | `3307` |
| Database | `spiderman_universe` |
| Username | `root` |
| Password | Empty |

These values must match your local MariaDB/MySQL configuration. XAMPP installations commonly use port `3306` or `3307`; check the port shown in your XAMPP Control Panel and update `config/database.php` if necessary.

The values above are for local development only. Use secure credentials and an appropriate configuration method before deploying anywhere public.

### 4. Prepare the database

**Important:** The repository currently contains `database/migrations.sql`, which creates the additional `user_tokens` table. It does **not** contain the complete base database schema or the project's original seed data. The migration alone cannot create the full application database.

To run the complete application:

1. Create a MariaDB/MySQL database named `spiderman_universe`.
2. Obtain a compatible base database export for this project from the project owner.
3. Import that base SQL export into `spiderman_universe` using phpMyAdmin.
4. Select the imported database, open the **Import** tab, and run `database/migrations.sql` to add the token table if it does not already exist.

Do not import the migration as a replacement for the base database.

### 5. Start the application

1. Open the XAMPP Control Panel.
2. Start **Apache** and **MySQL** (MariaDB).
3. Confirm that the database connection settings match the running database service.
4. Visit:

```text
http://localhost/Spider-Man-Universe-V3/
```

If you extracted the project into a differently named folder, use that folder name in the URL.

## Optional: Configure Email

Password recovery and email verification need a working SMTP account to send messages. The repository includes `.env.example` as a reference for these environment variables:

- `SMTP_HOST`
- `SMTP_PORT`
- `SMTP_USERNAME`
- `SMTP_PASSWORD`
- `SMTP_ENCRYPTION`
- `MAIL_FROM_ADDRESS`
- `MAIL_FROM_NAME`
- `APP_BASE_URL`

Configure these values in your local environment before expecting email delivery. Do not commit real SMTP credentials or passwords to GitHub. If SMTP is not configured, email delivery will not work.

## Security Notes

The application includes several defensive measures, including:
- PDO prepared statements for database queries.
- Password hashing and password verification.
- Session ID regeneration during authentication.
- CSRF-token validation for state-changing forms.
- Output escaping for user/database content.
- Role checks for administrator functionality.
- Validation of uploaded profile images, including MIME/type checks and randomized filenames.
- Expiring, single-use recovery/verification tokens stored as hashes.
- Restricted direct access to selected configuration and database directories.

These measures are part of this academic project and should not be treated as a substitute for a full security review before production deployment.

## Documentation

For the detailed architecture, database design, implemented functionality, security notes, and local test report, see:

- [PROJECT_FINAL_REPORT.md](PROJECT_FINAL_REPORT.md)

## Author

**Omar Taha**  
Computer Science Student  
University Final-Term Project

## Run / Try It

To try the project locally, follow the setup steps above. You will need XAMPP, a compatible base database export, and the migration file included in this repository. The project is not currently hosted as a public live website.

---

**With great power comes great responsibility.** 🕷️
