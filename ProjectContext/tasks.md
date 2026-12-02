# DEVELOPMENT TASKS & PROGRESS TRACKER

**Specification:** [`project_context.md`](./project_context.md)  
**Last assessed:** 2026-12-03

## Assessment Notes

| Topic | Assessment |
|---|---|
| Current stage | Laravel scaffold and basic note CRUD/editor are present. Account management is partial; labels, attachments, note protection, sharing, real-time collaboration, PWA, and final submission work remain. |
| Critical specification gaps | `/` still shows the public welcome page instead of the notes dashboard. Note routes require both `auth` and `verified`, preventing unverified users from using notes. The schema only partially meets the specification. |
| Verification basis | Status reflects source, migration, and view inspection. “Complete” means implementation was found in source; it was not runtime-tested in this assessment. |
| Test/tool limitation | PHP and Composer are unavailable in the current terminal, so Laravel tests, migrations, and runtime behavior could not be verified. |
| Environment privacy | `.env` was not inspected. |
| Responsibility | Existing implementation is credited to Hà. "Hà → Tân/Duy" means Hà made the current partial implementation and the named teammate owns completing that item. |
| Status meanings | **Complete** = implementation found; **Partial** = some implementation exists but acceptance criteria are not fully met; **Not started** = no sufficient implementation found. |

## Phase 1 — Project Setup & Architecture

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 1.1 | Repository structure and root URL: serve the application at `/`, not a subdirectory. | Partial | Laravel structure exists, but `/` currently renders the welcome page rather than the personalized notes dashboard. | Hà → Tân |
| 1.1 | Configure database, mail, WebSocket, and application secrets through environment variables; do not hardcode hosts or ports. | Not started | `.env` was intentionally not inspected; configuration was not fully audited. | Tân |
| 1.1 | Use relative URLs for static assets and uploaded media. | Not started | No full audit or upload implementation verified. | Tân |
| 1.2 | Users schema: unique email, display name, bcrypt password, avatar, verification/reset data, and preferences (font size, note color, theme). | Partial | Basic identity/auth columns and separate theme/font-size/color fields exist. Avatar and the specified schema/features are missing. | Hà → Tân |
| 1.2 | Notes schema: owner, title/content, pin fields, lock state/password hash, timestamps. | Partial | Owner, title/content, pin fields, timestamps exist. Lock state is missing; migration has a `note_password` string and no verified hashing behavior. | Hà → Tân |
| 1.2 | Image attachment schema: one or more images per note. | Not started | No `note_images` table found. | Duy |
| 1.2 | Labels and pivot: user-owned labels, many-to-many notes, deleting a label only unlinks it. | Partial | `labels` and `label_note` tables exist. CRUD, model relations, filtering, and deletion behavior are not implemented. | Duy |
| 1.2 | Shared notes schema: note, owner, registered recipient, permission, and shared timestamp. | Partial | `shared_notes` exists, but recipient is stored as email rather than a user relation; it has generic timestamps, not an explicit `shared_at`. | Duy |

## Phase 2 — Account Management (Rubric #1–#8, 2.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 2.1 | Unauthenticated users are redirected to login on protected routes. | Complete | Note routes use `auth` middleware. Runtime behavior was not tested. | Hà |
| 2.1 | Successful login opens the personalized notes dashboard at `/`. | Partial | Login redirects to `/home`; `/` is public and still shows the welcome page. | Hà → Tân |
| 2.2 | Registration has only email, display name, password, and password confirmation. | Complete | Four fields are present; the display-name field is currently labeled `Name`. | Hà |
| 2.2 | Hash account passwords with bcrypt before storage. | Complete | Registration uses Laravel `Hash::make`; runtime/configuration was not tested. | Hà |
| 2.2 | Automatically log the user in after registration. | Complete | Laravel UI registration flow provides this behavior; runtime was not tested. | Hà |
| 2.2 | Send an activation email with a verification link. | Partial | Laravel email-verification flow is scaffolded; asynchronous delivery is not configured/verified. | Hà → Tân |
| 2.2 | Allow unverified users to use features while showing a prominent verification warning. | Not started | Warning banner is absent. `verified` middleware currently blocks unverified users from notes. | Tân |
| 2.2 | Activation link verifies the account and removes the warning. | Partial | Signed verification routes/controller exist; end-to-end behavior and banner are not verified/implemented. | Hà → Tân |
| 2.3 | Login and logout. | Complete | Laravel UI authentication controller/routes are present; runtime was not tested. | Hà |
| 2.3 | Forgot/reset password by email link or OTP; reset screen updates password and requires manual login afterward. | Partial | Laravel UI scaffolding exists, but the specified full flow and post-reset behavior are not verified; reset controller redirects to `/home`. | Hà → Tân |
| 2.4 | View/edit profile and upload/update avatar. | Not started | No profile UI or avatar flow found. | Tân |
| 2.4 | Change account password after verifying current password; confirm the new password twice. | Not started | No change-password feature found. | Tân |
| 2.4 | Preferences UI and persistence for note font size, default note color, and global light/dark theme. | Partial | User-table columns/defaults exist; settings UI and application behavior were not found. | Tân |

## Phase 3 — Simple Note Management (Rubric #9–#20, 4.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 3.1 | Notes dashboard defaults to Grid View. | Complete | Notes view uses grid-oriented Bootstrap columns. | Hà |
| 3.1 | Toggle between Grid and List views; persist the user's choice. | Partial | Client-side toggle exists; persistence is absent and runtime behavior was not tested. | Hà → Duy |
| 3.2 | Use one shared editor/modal for create and edit. | Complete | A single note modal is used for both actions. | Hà |
| 3.2 | Editor fields are only Title and Content, with image/label controls only where specified. | Partial | Current editor has Title and Content only; image and label controls are missing. | Hà → Duy |
| 3.2 | Debounced auto-save with status feedback and no manual Save button. | Partial | Debounced save/status UI exists, but edits made while a save request is in flight may be skipped. | Hà |
| 3.3 | Require confirmation before deleting a note. | Complete | Delete action uses a confirmation dialog. | Hà |
| 3.3 | Attach one or multiple images and show thumbnails on note cards. | Not started | No upload/attachment implementation found. | Duy |
| 3.4 | Sort newest notes first by creation or last-modified time. | Complete | Query orders by `pinned_at` and then `updated_at` descending. | Hà |
| 3.4 | Pin/unpin notes; pinned notes stay above unpinned notes and sort by pin time. | Complete | Update endpoint changes pin state/timestamp; listing orders by pin timestamp. Runtime behavior was not tested. | Hà |
| 3.5 | Live search as the user types, debounced (e.g. 300 ms), with no Search button. | Partial | Client-side live filtering exists but is immediate, not debounced. | Hà |
| 3.5 | Search both title and content. | Complete | Filtering uses rendered note text containing title and content. | Hà |
| 3.6 | Label CRUD: view, create, rename, delete. | Not started | Table exists; no manager or CRUD behavior found. | Duy |
| 3.6 | Attach/detach zero, one, or multiple labels to notes. | Not started | No model relations or editor controls found. | Duy |
| 3.6 | Filter notes by label; deleting labels unlinks only; renaming updates associated notes. | Not started | No filtering or verified data-integrity behavior found. | Duy |

## Phase 4 — Advanced Note Management (Rubric #21–#24, 2.0 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 4.1 | Enable/disable note password with double-entry confirmation; hash the password. | Not started | No lock workflow; current schema does not define the required lock state/hash fields. | Tân |
| 4.1 | Require note password before viewing, editing, or deleting a locked note. | Not started | No access guard found. | Tân |
| 4.1 | Change note password only after verifying current password and confirming the new password twice. | Not started | No workflow found. | Tân |
| 4.2 | Share with one or more registered email recipients and assign Read-Only/Edit per recipient. | Not started | A partial database table exists; no sharing UI or behavior found. | Duy |
| 4.2 | Owner can review recipients/permissions, change permissions, or revoke access. | Not started | No owner controls found. | Duy |
| 4.2 | Notify recipients by email or prominent in-app notification. | Not started | No notification behavior found. | Duy |
| 4.2 | “Shared With Me” view shows permission, owner identity, and shared timestamp. | Not started | No shared-notes view found. | Duy |
| 4.3 | WebSocket-based real-time collaboration for Edit permission. | Not started | No WebSocket setup or collaboration flow found. | Duy |
| 4.4 | Show pinned, password-protected, and shared icons on note cards in both layouts. | Partial | Pinned badge exists; protected/shared indicators and a verified list-view presentation are missing. | Duy |

## Phase 5 — UI/UX, Responsiveness & PWA (Rubric #25–#27, 1.5 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 5.1 | Modern, intuitive, accessible UI with loading states, clear feedback/toasts, and empty states. | Partial | Basic Bootstrap UI and an empty state exist; full UX polish, accessibility, loading, and toast behavior are not verified. | Hà |
| 5.2 | Responsive behavior across smartphones, tablets, and desktop; test/refine each range. | Partial | Bootstrap responsive classes are present; breakpoint testing/refinement is not verified. | Hà |
| 5.3 | PWA manifest and service worker cache the app shell/static assets. | Not started | No manifest/service-worker implementation found. | Duy |
| 5.3 | Store notes for offline viewing and queue offline edits/creations in IndexedDB or equivalent. | Not started | No offline storage/queue found. | Duy |
| 5.3 | Automatically sync queued changes when connectivity returns. | Not started | No synchronization behavior found. | Duy |

## Phase 6 — Deployment & Final Submission (Rubric #28, 0.5 pts)

| ID | Task / acceptance criteria | Status | Evidence / remaining work | Người phụ trách |
|---|---|---|---|---|
| 6.1 | Choose one delivery path: public HTTPS deployment with working database; one-command Docker Compose stack; or clean source + database dump + detailed instructions. | Partial | `compose.yaml` exists, but one-command setup and runtime have not been verified; no public deployment was verified. | Duy |
| 6.2 | Audit for unrequested features and hardcoded hosts/ports; clean generated files/caches for submission. | Not started | No complete audit/cleanup performed. | Hà |
| 6.3 | Produce `Rubrik.docx` with self-assessment, live URL, and test credentials. | Not started | Deliverable not found. | Hà |
| 6.3 | Package `source/` with clean source (exclude `node_modules`, `vendor`, `.git`, build caches) and SQL dump or `docker-compose.yml`. | Not started | Submission package not prepared. | Hà |
| 6.3 | Record `demo.mp4` or provide YouTube link: 1080p, all team members, all 28 criteria in order. | Not started | Demo not found. | Hà |
| 6.3 | Provide `readme.txt` with setup instructions, architecture notes, live URL, and pre-populated test accounts. | Not started | Deliverable not found. | Hà |
| 6.3 | Zip all required deliverables as `id1_fullname1_id2_fullname2.zip`. | Not started | Archive not found. | Hà |

## Rubric Progress Summary

| # | Criterion | Points | Status | Người phụ trách |
|---:|---|---:|---|---|
| 1 | User registration | 0.25 | Complete | Hà |
| 2 | Account activation | 0.25 | Partial | Hà → Tân |
| 3 | User login and logout | 0.25 | Complete | Hà |
| 4 | Password reset | 0.25 | Partial | Hà → Tân |
| 5 | View profile and avatar | 0.25 | Not started | Tân |
| 6 | Edit profile and avatar | 0.25 | Not started | Tân |
| 7 | Change password | 0.25 | Not started | Tân |
| 8 | User preferences (font size, note color, dark/light theme) | 0.25 | Partial | Hà → Tân |
| 9 | Display notes in List view | 0.25 | Partial | Hà → Duy |
| 10 | Display notes in Grid view | 0.25 | Complete | Hà |
| 11 | Create notes (Title and Content only) | 0.25 | Complete | Hà |
| 12 | Update notes (same UI as Create) | 0.25 | Complete | Hà |
| 13 | Delete notes with confirmation | 0.25 | Complete | Hà |
| 14 | Auto-save notes without Save button | 0.25 | Partial | Hà |
| 15 | Attach single/multiple images | 0.25 | Not started | Duy |
| 16 | Pin notes to top, ordered by pin time | 0.25 | Complete | Hà |
| 17 | Debounced live search without Search button | 0.25 | Partial | Hà |
| 18 | Label management (list, add, edit, delete) | 0.25 | Not started | Duy |
| 19 | Attach labels to notes | 0.25 | Not started | Duy |
| 20 | Filter notes by labels | 0.25 | Not started | Duy |
| 21 | Enable/disable note password with double confirmation | 0.50 | Not started | Tân |
| 22 | Protect notes and change note password | 0.50 | Not started | Tân |
| 23 | Share/receive notes with permissions and revoke controls | 0.50 | Not started | Duy |
| 24 | Real-time collaboration using WebSockets | 0.50 | Not started | Duy |
| 25 | UI and UX | 0.50 | Partial | Hà |
| 26 | Responsive design | 0.50 | Partial | Hà |
| 27 | Offline capabilities (PWA and sync) | 0.50 | Not started | Duy |
| 28 | Online deployment with HTTPS | 0.50 | Not started | Duy |

## Specification Constraints to Preserve

| Constraint | Required when implementing |
|---|---|
| Scope | Implement only the requirements in [`project_context.md`](./project_context.md); do not add unrequested fields, pages, or features. |
| URLs and hosting | Use relative URLs; do not hardcode hostnames/ports; serve the app at the root URL. |
| Note editor | Use the same UI for create/edit; only Title and Content plus specified image/label controls; no manual Save button. |
| Search | Search title and content as the user types; debounce it; no Search button. |
| Submission archive | Name it `id1_fullname1_id2_fullname2.zip` and include the four deliverables described in Phase 6.3. |
