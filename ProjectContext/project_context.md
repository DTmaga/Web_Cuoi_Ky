# PROJECT SPECIFICATIONS: NOTE MANAGEMENT APPLICATION
**Course:** 503073 - Web Programming & Applications (Ton Duc Thang University)  
**Semester:** II / 2024-2025  
**Last Updated:** 02/01/2025  

---

## ⚠️ CRITICAL RULES & CONSTRAINTS (READ FIRST)
1. **STRICT COMPLIANCE:** Adhere strictly to the functionalities outlined in this document. **DO NOT** invent, modify, or add any unrequested features (e.g., no extra fields in forms, no extra pages). Introducing unrelated or extra features will result in **disqualification (0 points)**.
2. **NO HARDCODING:** Always use **relative URLs** (e.g., `images/phone.jpg` instead of `http://localhost:8080/images/phone.jpg`). Never hardcode hostnames or ports in the source code.
3. **ROOT DIRECTORY SERVING:** The application must be served directly at the root URL (e.g., `http://localhost:8080/`), NOT in a subdirectory (e.g., `http://localhost:8080/final_project`).
4. **TECH STACK:** Permitted to use libraries/frameworks (e.g., Bootstrap, React for Frontend; Laravel, Node.js for Backend; MySQL for Database).

---

## I. SYSTEM OVERVIEW
Develop a web-based **Note Management Application** enabling users to create, organize, secure, and collaborate on notes containing text, images, and attached files.

---

## II. FUNCTIONAL REQUIREMENTS

### 2.1 Account Management (2.0 Points)
* **Authentication Flow:**
  * Unauthenticated users accessing any protected route must be **immediately redirected to the Login page**.
  * Successful login redirects to the user's personalized homepage (notes dashboard).
* **User Registration:**
  * **Required Fields ONLY:** `Email address`, `Display name`, `Password`, and `Confirm Password`. (Do not add extra fields).
  * **Security:** Passwords must be hashed using **bcrypt** before database storage.
  * **Post-Registration:** Auto-login the user immediately upon registration. Simultaneously, send an **activation email** containing an activation link.
* **Account Activation:**
  * Unverified users can still access all features, **EXCEPT** a prominent warning banner/notification must be displayed on the UI advising them to verify their email.
  * Clicking the activation link verifies the account and permanently removes the warning banner.
* **Password Reset:**
  * Recover password via email using either a **reset link** or an **OTP** sent to the registered email.
  * Redirect to a new password entry screen. After resetting, the user must **log in manually**.
* **Profile & Preferences:**
  * View and Edit profile (including avatar upload/update). *(Inferred from rubric #5-#6; not described in the spec text.)*
  * Change password (requires current password). *(Inferred from rubric #7; requiring the current password and typing the new one twice are best-practice assumptions, not spec text.)*
  * **User Preferences Screen:** Allow users to customize note font size, default note colors, and toggle between **Light and Dark themes**.

### 2.2 Simple Note Management (4.0 Points)
* **Layouts:**
  * Default layout: **Grid View**.
  * Must support toggling between **Grid View** and **List View**.
* **Create & Edit Notes (CRITICAL CONSTRAINTS):**
  * **Fields Allowed:** **ONLY `Title` and `Content`** (plus image attachments/labels as specified below). No extra attributes allowed.
  * **Unified Interface:** Must use the **exact same UI component/modal/screen** for both adding and editing notes. Separate screens are forbidden.
  * **Auto-Save:** Note content must **save automatically** as the user types/edits (debounced). **DO NOT** include a manual "Save" button.
* **Delete Notes:**
  * Must always trigger a **confirmation dialog** requiring explicit user consent before deletion.
* **Image Attachments:**
  * Support attaching **one or multiple images** to a note.
* **Sorting & Pinning:**
  * **Default Sort:** Chronological by `creation time` or `last modified time` (newest at the top).
  * **Pinning:** Users can pin notes to the top. Pinned notes always appear above unpinned notes. Multiple pinned notes must be sorted by the **time they were pinned**.
* **Search Functionality:**
  * **Live Search:** Trigger search automatically as the user types (debouncing is recommended; the spec only gives `300ms` as an example, it is not mandatory). **DO NOT** use a "Search" submit button.
  * **Scope:** Search across both `title` and `content`.
* **Label Management:**
  * CRUD operations for labels: View all, Add, Rename, Delete.
  * A note can have `0`, `1`, or `multiple` labels.
  * **Filtering:** Filter displayed notes by selecting specific labels.
  * **Data Integrity:**
    * Deleting a label **must NOT delete** the notes associated with it (only unlink).
    * Renaming a label must **automatically update** across all associated notes.

### 2.3 Advanced Note Management (2.0 Points)
* **Password-Protected Notes:**
  * Users can lock individual notes with a **note-specific password** (independent of the account password).
  * **Best Practice UX/Security (Required for full points):** *(Derived from spec section 2.5 "Better Approach", not the main description.)*
    * **Enable/Create:** Must enter the note password **twice** for confirmation.
    * **Access:** Prompt a password dialog before allowing **viewing, editing, or deleting** a locked note.
    * **Change Password:** Must verify the **current note password** first, then enter the new password **twice**.
    * **Disable Protection:** Must verify the **current note password** before disabling.
* **Note Sharing & Collaboration:**
  * **Sharing Mechanism:** Share notes via recipients' **registered email addresses** (validate that the email exists in the system). Support sharing with one or multiple recipients.
  * **Permissions:** Assign `Read-Only` or `Edit` rights per recipient.
  * **Owner Controls:** The owner must see a detailed overview of a shared note (list of recipient emails, their permission levels) and can **modify permissions or revoke access** at any time.
  * **Notifications:** Notify recipients via email and/or a prominent in-app notification upon login.
  * **Shared With Me Section:** Dedicated view displaying all notes shared with the user, clearly showing:
    1. Permission status (`Read-Only` vs `Editable`).
    2. Owner's identity (who shared it).
    3. Timestamp of when it was shared.
  * **Real-Time Collaboration:** For notes shared with `Edit` permissions, implement **WebSocket** technology so multiple users can edit simultaneously and see changes in real time.
* **Visual Status Indicators:**
  * Display clear, recognizable **icons** on note cards (in **both Grid and List views**) indicating if a note is **Pinned**, **Password-Protected**, or **Shared**, without needing to open the note.

---

## III. NON-FUNCTIONAL & TECHNICAL REQUIREMENTS (2.0 Points)

1. **UI / UX (0.5 Points):**
   * Must be above average, modern, intuitive, responsive to user actions (loading states, clear feedback/toasts), and accessible. Basic/default styling earns 0 points.
2. **Responsive Design (0.5 Points):**
   * Must adapt seamlessly across **Smartphones**, **Tablets**, and **Desktop monitors** using proper CSS media queries / responsive frameworks.
3. **Offline Capabilities - PWA (0.5 Points):**
   * Implement Progressive Web App (PWA) features using Service Workers and a client-side local database (e.g., IndexedDB / LocalStorage).
   * Users must be able to view (and ideally interact with) notes while offline, with automatic **data synchronization** to the backend database (e.g., MySQL) once the internet connection is restored.
4. **Deployment / Environment Setup (0.5 Points):**
   * To earn the 0.5 points, the spec requires deploying the website **and** database online on a public platform (domain name), running without errors and staying operational during the grading period. The rubric's top level also expects **HTTPS**, good performance and high uptime.
   * **Alternative (if online deployment is not feasible):** `docker-compose`. You must follow the **instructor's guidelines and provided project template**. It is unclear whether this alternative earns the full 0.5 points; confirm with the instructor.
   * **Fallback (no deployment, no Docker):** The project is still graded, but you must provide clean source code + database files + detailed `readme.txt`. Always use relative URLs and serve at the root URL. Missing/complex setup instructions = -2 points.

### Definition of Done (spec section 2.5)
The spec's descriptions are not exhaustive. A feature counts as **fully completed** only if it:
* works as described,
* includes proper error handling,
* has no critical security vulnerabilities,
* follows industry best practices used by comparable services.

---

## IV. EVALUATION RUBRIC CHECKLIST (28 CRITERIA)

* **Account Management (2.0 pts):**
  1. `[0.25]` User registration
  2. `[0.25]` Account activation
  3. `[0.25]` User login and logout
  4. `[0.25]` Password reset
  5. `[0.25]` View profile and avatar
  6. `[0.25]` Edit profile and avatar
  7. `[0.25]` Change password
  8. `[0.25]` User preferences (font size, note color, dark/light theme)
* **Simple Note Management (4.0 pts):**
  9. `[0.25]` Display notes in List view
  10. `[0.25]` Display notes in Grid view
  11. `[0.25]` Create notes (Title & Content only)
  12. `[0.25]` Update notes (Same UI as Create)
  13. `[0.25]` Delete notes (With confirmation dialog)
  14. `[0.25]` Auto-save notes (No Save button)
  15. `[0.25]` Attach images to notes (Single/Multiple)
  16. `[0.25]` Pin notes to top (Sorted by pin time)
  17. `[0.25]` Search notes (Live search, debounced, no button)
  18. `[0.25]` Label management (List, add, edit, delete)
  19. `[0.25]` Attach labels to notes
  20. `[0.25]` Filter notes based on labels
* **Advanced Note Management (2.0 pts):**
  21. `[0.50]` Enable and disable password on notes (Double-entry confirmation)
  22. `[0.50]` Password protection & change password on notes
  23. `[0.50]` Share and receive notes (Permissions, revoke, shared list details)
  24. `[0.50]` Collaboration and real-time modification (WebSockets)
* **Other Requirements (2.0 pts):**
  25. `[0.50]` UI and UX
  26. `[0.50]` Responsive design
  27. `[0.50]` Offline Capabilities (PWA + Sync)
  28. `[0.50]` Online deployment (HTTPS)

---

## V. SUBMISSION & DELIVERABLES STRUCTURE
When preparing the final build for submission, structure the output as `id1_fullname1_id2_fullname2.zip` containing:
1. `Rubrik.docx`: Self-assessment form + live URL + test credentials.
2. `source/`: Cleaned source code (remove `node_modules`, `vendor`, `.git`, build caches to save space) + database SQL file or `docker-compose.yml`.
3. `demo.mp4` (or YouTube link): 1080p video demonstrating **all 28 criteria sequentially** (unshown criteria = 0 points).
4. `readme.txt`: Setup instructions, architecture notes, live URL, and pre-populated test accounts.