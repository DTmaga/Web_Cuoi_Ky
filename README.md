# Note Management Application

Final project for course 503073, Web Programming & Applications (Ton Duc Thang University, semester II / 2024-2025).

A web app for creating, organizing and securing notes. It is built with Laravel 13, PHP 8.3 through 8.x (the Sail container uses PHP 8.5), Bootstrap 5 and Vite.

The full requirements are in [`ProjectContext/project_context.md`](ProjectContext/project_context.md). Task status and owners are tracked in [`ProjectContext/tasks.md`](ProjectContext/tasks.md). `README_laravel.md` is the stock Laravel readme.

## Features

Implemented:

- **Accounts:** registration with automatic login, activation email (unverified users can still work but see a warning banner), login and logout, password reset by email link.
- **Profile:** view and edit the display name, upload an avatar (JPG, PNG or WebP, up to 2 MB), and change the account password (requires the current password).
- **Preferences:** light or dark theme, note font size, and default note color.
- **Notes:** one shared editor for create and edit with debounced auto-save (no Save button), delete with confirmation, pinning (pinned notes first, ordered by pin time), live search over title and content, Grid and List view toggle, image attachments, and label management/filtering.
- **Note passwords:** set, change and remove a password per note (entered twice, hashed). A locked note hides its content, asks for the password before it is opened, edited or deleted, and locks again when the editor closes or after 10 idle minutes. Wrong attempts are limited to 5 per minute per note.
- **Sharing and collaboration:** share notes with registered users using read-only or edit permissions, manage access, receive in-app notifications, and see shared notes. Reverb provides real-time updates for collaborators with edit permission.
- **PWA and offline mode:** installable app shell, offline viewing and searching, and queued note changes that sync when connectivity returns.

## Requirements

- PHP `^8.3` with the `mbstring`, `fileinfo` and `pdo_sqlite` (or `pdo_mysql`) extensions. The Sail container uses PHP 8.5. The tests also need `gd` (PNG support) to generate fake images.
- Composer 2
- Node.js 20.19 or newer (or 22.12 or newer) and npm

## Local setup (SQLite)

```bash
composer setup                 # install PHP deps, create .env, generate key, migrate, build assets
php artisan storage:link       # needed once so uploaded avatars are served from /storage
composer run dev               # starts the web server, the queue worker and Vite
```

Open the address printed by `php artisan serve` (for example `http://localhost:8000`). The app is served at the root URL.

The queue worker is required. Verification emails are queued (`QUEUE_CONNECTION=database`) and are not sent unless `php artisan queue:listen` is running. `composer run dev` starts it for you.

If `database/database.sqlite` does not exist, create an empty file with that name before `composer setup` or `php artisan migrate`.

### Mail

The sample `.env` sends mail over SMTP to a host named `mailpit` (port 1025), which exists only inside Docker. For local development outside Docker, either set `MAIL_MAILER=log` and read the links in `storage/logs/laravel.log`, or run [Mailpit](https://mailpit.axllent.org/) locally and set `MAIL_HOST=127.0.0.1`. The Mailpit inbox is at `http://localhost:8025`.

### Test account

```bash
php artisan db:seed
```

This creates `test@example.com` with the password `password`.

## Docker (Laravel Sail)

`compose.yaml` runs the Laravel app, MySQL 8.4, Redis, a queue worker, Reverb, and Mailpit.

1. Copy `.env.example` to `.env` and configure the Docker database connection:

   ```dotenv
   APP_URL=http://localhost
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=laravel
   DB_USERNAME=sail
   DB_PASSWORD=password
   ```

2. Install PHP dependencies on the host. This provides the Sail runtime files needed to build the app image:

   ```bash
   composer install
   ```

3. Build and start the services, then prepare the application:

   ```bash
   docker compose up -d --build
   docker compose exec laravel.test php artisan key:generate
   docker compose exec laravel.test php artisan migrate --force
   docker compose exec laravel.test php artisan storage:link
   docker compose exec laravel.test npm install
   docker compose exec laravel.test npm run build
   ```

4. The app is on `http://localhost` (change the port with `APP_PORT`) and Mailpit is on `http://localhost:8025`. The Compose stack includes the queue worker and Reverb services.

The public demo URL is listed in `readme.txt`. It could not be verified from this environment; Cloudflare quick-tunnel URLs may expire or change.

## Tests

```bash
php artisan test
```

The tests use a SQLite file named `testing` in the project root, which is ignored by Git and recreated automatically.

Format PHP code before committing:

```bash
vendor/bin/pint --dirty
```

## Project conventions

- Serve the app at the root URL and use relative URLs only. Do not hardcode hosts or ports.
- Note create and edit use the same modal, with Title and Content fields plus the specified image and label controls. Do not add unrequested fields, pages or features.
- Keep secrets in `.env`, never in code.
- Update `ProjectContext/tasks.md` when a task changes status. Use "A → B" in the owner column when B completed a task that belongs to A.
