================================================================================
PROJECT: NOTE MANAGEMENT WEB APPLICATION (WEB_CUOI_KY)
================================================================================

1. PUBLIC DEMO URL (HTTPS)
--------------------------------------------------------------------------------
Configured Root URL:  https://smoke-civil-geo-thousand.trycloudflare.com
Configured Login URL: https://smoke-civil-geo-thousand.trycloudflare.com/login
This Cloudflare quick-tunnel URL could not be verified from this environment.
Quick-tunnel hostnames may expire or change; confirm the current URL before
using or submitting it.

2. PRE-POPULATED TEST ACCOUNTS
--------------------------------------------------------------------------------
Local account created by `php artisan db:seed`:
- Email:    test@example.com
- Password: password

Deployment/demo account (not created by the local database seeder):
- Email:    duy@example.com
- Password: 123456789
Use these credentials only for the test/demo deployment.

3. ARCHITECTURE & TECH STACK NOTES
--------------------------------------------------------------------------------
- Backend Framework: Laravel 13 (Composer requires PHP ^8.3; the Sail
  Docker runtime uses PHP 8.5)
- Frontend: Blade Templates, Bootstrap 5, Vanilla JavaScript, Vite
- Database: MySQL 8.4 in Docker (users, notes, labels, label_note,
  note_images, shared_notes, notifications)
- Cache & Queue: Redis + Laravel Queue Worker
- Real-time Collaboration: Laravel Reverb (WebSockets) + Laravel Echo
- Offline & PWA: Web App Manifest (/manifest.json), Service Worker (/sw.js),
  and per-user IndexedDB storage + auto-sync queue (/js/offline-notes.js)
- Containerization: 6-service Docker Compose stack (laravel.test, mysql,
  redis, queue, reverb, mailpit)

4. LOCAL SETUP INSTRUCTIONS (DOCKER COMPOSE)
--------------------------------------------------------------------------------
Prerequisites: Docker Desktop, Git, Composer 2, and PHP 8.3-8.x for
installing the PHP dependencies on the host.

Step 1: Clone the repository and enter the project directory
  git clone https://github.com/DTmaga/Web_Cuoi_Ky.git
  cd Web_Cuoi_Ky

Step 2: Configure environment variables
  copy .env.example .env
  Edit .env and set:
    APP_URL=http://localhost
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password

Step 3: Install PHP dependencies on the host. This creates the Sail runtime
files required by the Docker image build.
  composer install

Step 4: Build and start all Docker services
  docker compose up -d --build

Step 5: Prepare the application and build frontend assets
  docker compose exec laravel.test php artisan key:generate
  docker compose exec laravel.test php artisan migrate --force
  docker compose exec laravel.test php artisan storage:link
  docker compose exec laravel.test npm install
  docker compose exec laravel.test npm run build

Step 6: Access the application
- Web Application: http://localhost
- Mailpit (Email verification / password reset testing): http://localhost:8025

Step 7: Run automated feature tests
  docker compose exec laravel.test php artisan test

5. IMPLEMENTED FEATURES & OPTIONAL CAPABILITIES
--------------------------------------------------------------------------------
Core & Advanced Requirements:
- Account management: Registration, email activation (Mailpit), login/logout,
  password reset, profile & avatar management, user preferences (theme,
  font size, default note color).
- Note management: Shared create/edit modal with debounced auto-save,
  Grid/List layout toggle (persisted), pin notes, confirmation on delete,
  debounced live search (title & content), multi-image attachments, and
  label management/filtering.
- Security: Password-protected notes (bcrypt hashed, session unlock guard,
  rate-limited verification attempts).
- Sharing & Collaboration: Share notes with registered users by email with
  Read-Only or Edit permissions, permission updates/revocation, in-app
  notifications, "Shared With Me" view, and real-time WebSocket sync via
  Laravel Reverb.

Optional Features Implemented:
- Progressive Web App (PWA) & Offline Mode: Installable web manifest, Service
  Worker caching app shell/assets, offline viewing/searching/filtering,
  offline note creation/editing/deletion queued in IndexedDB, and automatic
  background synchronization when network connectivity returns.
================================================================================