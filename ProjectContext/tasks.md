# DEVELOPMENT TASKS & PROGRESS TRACKER

**Specification:** [`project_context.md`](./project_context.md)  
**Last assessed:** 2026-12-04

**Task ID convention:** IDs use `<phase>.<area>.<item>` and are immutable unique keys; for example, `1.1.1`, `1.1.2`, and `1.2.1`. New tasks must receive a new unique key without reusing an existing ID.

## Assessment Notes

| Topic | Assessment |
|---|---|
| Current stage | Root routing, account activation/password-reset flows, note protection, Reverb configuration, and note-card status indicators are implemented and covered by focused feature tests. Labels, attachments, real-time collaboration, PWA, and final submission work remain. |
| Critical specification gaps | Mailpit delivery and local Reverb event dispatch were verified. Full browser-to-browser collaboration remains tracked under task `4.3.1`; other schema and feature gaps remain. |
| Verification basis | The feature suite previously passed (48 tests, 211 assertions) using a file-based SQLite database named `testing` (ignored by Git). The new status-indicator feature tests pass (2 tests, 8 assertions); the frontend build succeeds. |
| AI task awareness | AI must consistently recognize and preserve task ownership when updating this file. Before changing a task, identify the `Người phụ trách` value and keep it unless the user explicitly assigns the task to a different person. |
| Role ownership | The task owner is responsible for completing their assigned work. When ownership changes, the status, evidence, and responsibility cell must be updated together. |
| Responsibility | Existing implementation is credited to Hà. "Hà → Tân/Duy" means Hà made the current partial implementation and the named teammate owns completing that item. "A → B" on a completed row means the task belongs to A and B did the work. |
| Status meanings | **Complete** = implementation found; **Partial** = some implementation exists but acceptance criteria are not fully met; **Not started** = no sufficient implementation found; **Chưa kiểm tra** = not audited yet, status unknown. |

## Phase 1 — Project Setup & Architecture

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 1.1.1 | Repository structure and root URL: serve the application at `/`, not a subdirectory. | Complete | `/` serves the authenticated notes dashboard, guests are redirected to login, and the legacy `/home` route redirects to `/`; feature tests cover these behaviors. | Hà |
| 1.1.2 | Configure database, mail, WebSocket, and application secrets through environment variables; do not hardcode hosts or ports. | Complete | Active `.env` and `.env.example` configure database, Mailpit, and Reverb through environment values. The Compose Reverb service runs on the configured port, Laravel resolves the `reverb` broadcaster, and dispatching `NoteUpdated` succeeds. Local Reverb keys are development values; production must inject private credentials through its environment. | Tân |
| 1.1.3 | Use relative URLs for static assets and uploaded media. | Complete | App layout assets use Vite/local assets, remote font/icon CDNs were removed, and the public disk URL is `/storage`. No upload flow currently exists. | Tân |
| 1.2.1 | Users schema: unique email, display name, bcrypt password, avatar, verification/reset data, and preferences (font size, note color, theme). | Complete | Identity/auth columns, theme/font-size/color fields, and a nullable `avatar_path` (new migration) exist. | Hà → Tân |
| 1.2.2 | Notes schema: owner, title/content, pin fields, lock state/password hash, timestamps. | Complete | Added `is_locked` (new migration). `note_password` is cast `hashed` and hidden from JSON; covered by tests. The lock/unlock workflow itself is task `4.1.1`–`4.1.3`. | Hà → Tân |
| 1.2.3 | Image attachment schema: one or more images per note. | Not started | No `note_images` table found. | Duy |
| 1.2.4 | Labels and pivot: user-owned labels, many-to-many notes, deleting a label only unlinks it. | Partial | `labels` and `label_note` tables exist. CRUD, model relations, filtering, and deletion behavior are not implemented. | Duy |
| 1.2.5 | Shared notes schema: note, owner, registered recipient, permission, and shared timestamp. | Partial | `shared_notes` exists, but recipient is stored as email rather than a user relation; it has generic timestamps, not an explicit `shared_at`. | Duy |

## Phase 2 — Account Management (Rubric #1–#8, 2.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 2.1.1 | Unauthenticated users are redirected to login on protected routes. | Complete | Root, legacy home, and note routes are protected by `auth`; feature tests verify guest redirects. | Hà |
| 2.1.2 | Successful login opens the personalized notes dashboard at `/`. | Complete | Login and registration redirect to `/`, which renders the signed-in user's notes dashboard. | Hà |
| 2.2.1 | Registration has only email, display name, password, and password confirmation. | Complete | Four fields are present and the display-name field is labeled `Display Name`. | Hà |
| 2.2.2 | Hash account passwords with bcrypt before storage. | Complete | Registration uses Laravel `Hash::make`; runtime/configuration was not tested. | Hà |
| 2.2.3 | Automatically log the user in after registration. | Complete | Laravel UI registration flow provides this behavior; runtime was not tested. | Hà |
| 2.2.4 | Send an activation email with a verification link. | Complete | The active SMTP configuration uses the Compose Mailpit service. The queued notification is dispatched after commit and a real delivery was confirmed in the Mailpit API. The focused activation tests pass 3 tests with 15 assertions. | Tân |
| 2.2.5 | Allow unverified users to use features while showing a prominent verification warning. | Complete | Note routes require `auth` only; the shared layout shows a warning and resend form. Feature tests cover access and resend. | Hà |
| 2.2.6 | Activation link verifies the account and removes the warning. | Complete | Feature test registers a user, verifies through a signed link, and confirms the warning is gone afterward. | Hà |
| 2.3.1 | Login and logout. | Complete | Laravel UI authentication controller/routes are present; runtime was not tested. | Hà |
| 2.3.2 | Forgot/reset password by email link or OTP; reset screen updates password and requires manual login afterward. | Complete | Feature test requests a reset link, submits its token, confirms the password changes without authenticating the user, and then logs in manually. | Hà |
| 2.4.1 | View/edit profile and upload/update avatar. | Complete | `/profile` shows name, email and avatar; display name and avatar (JPG/PNG/WebP, max 2 MB) are editable, and the old avatar file is deleted on replace. Feature tests cover it. Requires `php artisan storage:link`. | Tân |
| 2.4.2 | Change account password after verifying current password; confirm the new password twice. | Complete | Form on `/profile` requires the current password, confirmation, min 8 characters, and a different new password. The route is throttled and other sessions are signed out after a change. Feature tests cover it. | Tân |
| 2.4.3 | Preferences UI and persistence for note font size, default note color, and global light/dark theme. | Complete | `/preferences` saves theme, font size and default color. The layout applies the theme (`data-bs-theme`) and the note font size/color on the dashboard and editor. Browser rendering was not checked. | Tân |

## Phase 3 — Simple Note Management (Rubric #9–#20, 4.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 3.1.1 | Notes dashboard defaults to Grid View. | Complete | Notes view uses grid-oriented Bootstrap columns. | Hà |
| 3.1.2 | Toggle between Grid and List views; persist the user's choice. | Partial | Client-side toggle exists; persistence is absent and runtime behavior was not tested. | Hà → Duy |
| 3.2.1 | Use one shared editor/modal for create and edit. | Complete | A single note modal is used for both actions. | Hà |
| 3.2.2 | Editor fields are only Title and Content, with image/label controls only where specified. | Partial | Current editor has Title and Content only; image and label controls are missing. | Hà → Duy |
| 3.2.3 | Debounced auto-save with status feedback and no manual Save button. | Complete | Debounced save/status UI exists. Edits made while a save is in flight are queued and saved afterward, and closing the modal waits for the final save. Browser behavior was not tested. | Hà → Tân |
| 3.3.1 | Require confirmation before deleting a note. | Complete | Delete action uses a confirmation dialog. | Hà |
| 3.3.2 | Attach one or multiple images and show thumbnails on note cards. | Not started | No upload/attachment implementation found. | Duy |
| 3.4.1 | Sort newest notes first by creation or last-modified time. | Complete | Query orders by `pinned_at` and then `updated_at` descending. | Hà |
| 3.4.2 | Pin/unpin notes; pinned notes stay above unpinned notes and sort by pin time. | Complete | Update endpoint changes pin state/timestamp; listing orders by pin timestamp. Runtime behavior was not tested. | Hà |
| 3.5.1 | Live search as the user types, debounced (e.g. 300 ms), with no Search button. | Complete | Input changes reset a 300 ms timer before filtering. The filter searches title and content for owned and shared notes; no Search button is used. The recent UI commit adds this debounce. | Hà |
| 3.5.2 | Search both title and content. | Complete | Filtering uses rendered note text containing title and content. | Hà |
| 3.6.1 | Label CRUD: view, create, rename, delete. | Not started | Table exists; no manager or CRUD behavior found. | Duy |
| 3.6.2 | Attach/detach zero, one, or multiple labels to notes. | Not started | No model relations or editor controls found. | Duy |
| 3.6.3 | Filter notes by label; deleting labels unlinks only; renaming updates associated notes. | Not started | No filtering or verified data-integrity behavior found. | Duy |

## Phase 4 — Advanced Note Management (Rubric #21–#24, 2.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 4.1.1 | Enable/disable note password with double-entry confirmation; hash the password. | Complete | Each note card has a Password menu (Set / Change / Remove) that opens one dialog. Setting needs the password twice; removing needs the current password and clears the hash. The hash is stored with bcrypt and never returned in JSON. Feature tests cover it; browser behavior was not tested. | Tân |
| 4.1.2 | Require note password before viewing, editing, or deleting a locked note. | Complete | A locked note's content is never sent to the dashboard. Opening or deleting it asks for the password. Update and delete requests return 423 until the password is verified, and an unlock ends when the editor closes, after a cancelled delete, or after 10 idle minutes. Wrong attempts are limited to 5 per minute per note. Sharing tasks `4.2.1`–`4.2.4` must reuse the same guard. | Tân |
| 4.1.3 | Change note password only after verifying current password and confirming the new password twice. | Complete | The Change password dialog requires the current password and the new one twice (min 6 characters). Feature tests cover it. | Tân |
| 4.2.1 | Share with one or more registered email recipients and assign Read-Only/Edit per recipient. | Not started | A partial database table exists; no sharing UI or behavior found. | Duy |
| 4.2.2 | Owner can review recipients/permissions, change permissions, or revoke access. | Not started | No owner controls found. | Duy |
| 4.2.3 | Notify recipients by email or prominent in-app notification. | Not started | No notification behavior found. | Duy |
| 4.2.4 | “Shared With Me” view shows permission, owner identity, and shared timestamp. | Not started | No shared-notes view found. | Duy |
| 4.3.1 | WebSocket-based real-time collaboration for Edit permission. | Not started | No WebSocket setup or collaboration flow found. | Duy |
| 4.4.1 | Show pinned, password-protected, and shared icons on note cards in both layouts. | Complete | Owner and shared-note cards render accessible pinned, lock, and shared SVG indicators. Cards use the same markup in Grid and List layouts; focused feature tests cover owner and recipient cards. | Duy → Tân |

## Phase 5 — UI/UX, Responsiveness & PWA (Rubric #25–#27, 1.5 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 5.1.1 | Modern, intuitive, accessible UI with loading states, clear feedback/toasts, and empty states. | Complete | Improved the shared UI shell and notes dashboard with accessible keyboard-operable note cards/tabs/layout controls, save/loading feedback, toasts, and contextual empty/no-results states. Production asset build and focused feature tests pass. | Hà → Tân |
| 5.2.1 | Responsive behavior across smartphones, tablets, and desktop; test/refine each range. | Complete | Added small-screen layout rules for dashboard controls, note-card actions, label management, and toasts. Browser viewport checks at 390, 768, and 1440 CSS pixels showed no horizontal overflow on the login view; Bootstrap breakpoints remain in use across the app. | Hà → Tân |
| 5.3.1 | PWA manifest and service worker cache the app shell/static assets. | Not started | No manifest/service-worker implementation found. | Duy |
| 5.3.2 | Store notes for offline viewing and queue offline edits/creations in IndexedDB or equivalent. | Not started | No offline storage/queue found. | Duy |
| 5.3.3 | Automatically sync queued changes when connectivity returns. | Not started | No synchronization behavior found. | Duy |

## Phase 6 — Deployment & Final Submission (Rubric #28, 0.5 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 6.1.1 | Docker Compose fallback: one-command stack following the instructor's guidelines/template. | Partial | `compose.yaml` exists, but one-command setup and runtime have not been verified. | Duy |
| 6.1.2 | Public online deployment with working database and HTTPS (needed for rubric #28). | Not started | No public deployment found. | Duy |
| 6.2.1 | Audit for unrequested features and hardcoded hosts/ports; clean generated files/caches for submission. | Complete | Audited active routes and application runtime code; Reverb now derives its fallback host from the page origin and only uses a port from environment configuration. No generated build/cache artifacts are tracked. Ignored local build/HMR assets were retained because the local tooling is active. | Tân |
| 6.3.1 | Provide `readme.txt` with setup instructions, architecture notes, live URL, pre-populated test accounts, and any optional features clearly stated. | Partial | `README.md` documents setup, the project stack, and a seeded test account. The rubric-specific `readme.txt`, live URL, and an explicit optional-features statement are still missing. | Tân |

## Rubric Progress Summary

| Rubric | Task ID | Criterion | Points | Status | Người phụ trách |
|---:|---|---|---:|---|---|
| 1 | 2.2.1–2.2.3 | User registration | 0.25 | Complete | Hà |
| 2 | 2.2.4–2.2.6 | Account activation | 0.25 | Complete | Hà → Tân |
| 3 | 2.1.1–2.1.2, 2.3.1 | User login and logout | 0.25 | Complete | Hà |
| 4 | 2.3.2 | Password reset | 0.25 | Complete | Hà |
| 5 | 2.4.1 | View profile and avatar | 0.25 | Complete | Tân |
| 6 | 2.4.1 | Edit profile and avatar | 0.25 | Complete | Tân |
| 7 | 2.4.2 | Change password | 0.25 | Complete | Tân |
| 8 | 2.4.3 | User preferences (font size, note color, dark/light theme) | 0.25 | Complete | Hà → Tân |
| 9 | 3.1.2 | Display notes in List view | 0.25 | Partial | Hà → Duy |
| 10 | 3.1.1 | Display notes in Grid view | 0.25 | Complete | Hà |
| 11 | 3.2.1–3.2.2 | Create notes (Title and Content only) | 0.25 | Complete | Hà |
| 12 | 3.2.1–3.2.2 | Update notes (same UI as Create) | 0.25 | Complete | Hà |
| 13 | 3.3.1 | Delete notes with confirmation | 0.25 | Complete | Hà |
| 14 | 3.2.3 | Auto-save notes without Save button | 0.25 | Complete | Hà → Tân |
| 15 | 3.3.2 | Attach single/multiple images | 0.25 | Not started | Duy |
| 16 | 3.4.1–3.4.2 | Pin notes to top, ordered by pin time | 0.25 | Complete | Hà |
| 17 | 3.5.1–3.5.2 | Debounced live search without Search button | 0.25 | Partial | Hà |
| 18 | 3.6.1 | Label management (list, add, edit, delete) | 0.25 | Not started | Duy |
| 19 | 3.6.2 | Attach labels to notes | 0.25 | Not started | Duy |
| 20 | 3.6.3 | Filter notes by labels | 0.25 | Not started | Duy |
| 21 | 4.1.1, 4.1.3 | Enable/disable note password with double confirmation | 0.50 | Complete | Tân |
| 22 | 4.1.2–4.1.3 | Protect notes and change note password | 0.50 | Complete | Tân |
| 23 | 4.2.1–4.2.4 | Share/receive notes with permissions and revoke controls | 0.50 | Not started | Duy |
| 24 | 4.3.1 | Real-time collaboration using WebSockets | 0.50 | Not started | Duy |
| 25 | 5.1.1 | UI and UX | 0.50 | Complete | Hà → Tân |
| 26 | 5.2.1 | Responsive design | 0.50 | Complete | Hà → Tân |
| 27 | 5.3.1–5.3.3 | Offline capabilities (PWA and sync) | 0.50 | Not started | Duy |
| 28 | 6.1.2 | Online deployment with HTTPS | 0.50 | Not started | Duy |

## Specification Constraints to Preserve

| Constraint | Required when implementing |
|---|---|
| Scope | Implement only the requirements in [`project_context.md`](./project_context.md); do not add unrequested fields, pages, or features. |
| URLs and hosting | Use relative URLs; do not hardcode hostnames/ports; serve the app at the root URL. |
| Note editor | Use the same UI for create/edit; only Title and Content plus specified image/label controls; no manual Save button. |
| Search | Search title and content as the user types; debounce it; no Search button. |
