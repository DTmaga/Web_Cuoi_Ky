================================================================================
PROJECT: NOTE MANAGEMENT WEB APPLICATION (WEB_CUOI_KY)
================================================================================

1. LIVE DEPLOYMENT URL (HTTPS)
--------------------------------------------------------------------------------
Live Root URL:  https://smoke-civil-geo-thousand.trycloudflare.com
Live Login URL: https://smoke-civil-geo-thousand.trycloudflare.com/login
(Hosted via Cloudflare Tunnel exposing the local 6-service Docker Compose
stack with valid HTTPS/SSL for PWA Service Worker and WebSocket support.)

2. PRE-POPULATED TEST ACCOUNTS
--------------------------------------------------------------------------------
Account:
- Email:    duy@example.com
- Password: 123456789

3. ARCHITECTURE & TECH STACK NOTES
--------------------------------------------------------------------------------
- Backend Framework: Laravel 12 (PHP 8.3)
- Frontend: Blade Templates, Bootstrap 5, Vanilla JavaScript, Vite
- Database: MySQL 8.0 (users, notes, labels, label_note, note_images,
  note_shares, notifications)
- Cache & Queue: Redis + Laravel Queue Worker
- Real-time Collaboration: Laravel Reverb (WebSockets) + Laravel Echo
- Offline & PWA: Web App Manifest (/manifest.json), Service Worker (/sw.js),
  and per-user IndexedDB storage + auto-sync queue (/js/offline-notes.js)
- Containerization: 6-service Docker Compose stack (laravel.test, mysql,
  redis, queue, reverb, mailpit)

4. LOCAL SETUP INSTRUCTIONS (DOCKER COMPOSE)
--------------------------------------------------------------------------------
Prerequisites: Docker Desktop, Git.

Step 1: Clone the repository and enter the project directory
  git clone https://github.com/DTmaga/Web_Cuoi_Ky.git
  cd Web_Cuoi_Ky

Step 2: Configure environment variables
  copy .env.example .env

Step 3: Start all Docker services
  docker compose up -d

Step 4: Install dependencies, build assets, and run migrations
  docker compose exec laravel.test composer install
  docker compose exec laravel.test php artisan key:generate
  docker compose exec laravel.test php artisan migrate --force
  docker compose exec laravel.test php artisan storage:link
  docker compose exec laravel.test npm install
  docker compose exec laravel.test npm run build

Step 5: Access the application
- Web Application: http://localhost
- Mailpit (Email verification / password reset testing): http://localhost:8025

Step 6: Run automated feature tests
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