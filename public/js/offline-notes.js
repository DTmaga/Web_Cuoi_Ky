(function () {
    const CACHE_NAME = 'notes-pwa-v3';
    const userKey = document.querySelector('meta[name="user-key"]')?.getAttribute('content') || 'guest';
    const DB_NAME = `web_cuoi_ky_offline_${userKey}`;
    const DB_VERSION = 1;
    const NOTES_STORE = 'notes';
    const QUEUE_STORE = 'sync_queue';

    let dbPromise = null;
    let isSyncingQueue = false;

    // Tự động lưu trang hiện tại & toàn bộ file Vite CSS/JS vào Cache Storage khi đang Online
    async function warmAppCache() {
        if (!navigator.onLine || !('caches' in window)) return;
        try {
            const cache = await caches.open(CACHE_NAME);
            const urlsToCache = new Set([
                window.location.pathname,
                '/notes',
                '/manifest.json',
                '/icon.svg',
                '/js/offline-notes.js'
            ]);

            document.querySelectorAll('link[rel="stylesheet"][href], script[src]').forEach((el) => {
                const rawUrl = el.getAttribute('href') || el.getAttribute('src');
                if (rawUrl && rawUrl.startsWith('/')) {
                    urlsToCache.add(rawUrl);
                }
            });

            await Promise.allSettled(
                Array.from(urlsToCache).map(async (url) => {
                    const res = await fetch(url, { credentials: 'same-origin' });
                    if (res && res.status === 200 && !res.redirected) {
                        await cache.put(url, res);
                    }
                })
            );
        } catch (err) {
            console.warn('Cache warmup skipped:', err);
        }
    }

    function openDB() {
        if (dbPromise) return dbPromise;
        dbPromise = new Promise((resolve, reject) => {
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = (event) => {
                const db = event.target.result;
                if (!db.objectStoreNames.contains(NOTES_STORE)) {
                    db.createObjectStore(NOTES_STORE, { keyPath: 'id' });
                }
                if (!db.objectStoreNames.contains(QUEUE_STORE)) {
                    db.createObjectStore(QUEUE_STORE, { keyPath: 'queueId', autoIncrement: true });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
        return dbPromise;
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function ensureNetworkBanner() {
        let banner = document.getElementById('network-status-banner');
        if (banner) return banner;

        banner = document.createElement('div');
        banner.id = 'network-status-banner';
        banner.className = 'position-fixed bottom-0 start-0 m-3 px-3 py-2 rounded-pill shadow d-flex align-items-center gap-2 small fw-semibold';
        banner.style.zIndex = '1080';
        banner.style.transition = 'all 0.25s ease';
        document.body.appendChild(banner);
        return banner;
    }

    let hideOnlineBannerTimer = null;

    async function updateNetworkIndicator(customText = null, forceShow = false) {
        const banner = ensureNetworkBanner();
        const online = navigator.onLine;
        const queue = await getAllQueueItems().catch(() => []);
        const pendingCount = queue.length;

        clearTimeout(hideOnlineBannerTimer);

        if (!online) {
            banner.classList.remove('d-none', 'bg-success', 'bg-primary', 'text-white');
            banner.classList.add('bg-warning', 'text-dark', 'border', 'border-dark-subtle');
            banner.innerHTML = `
                <span class="rounded-circle bg-danger d-inline-block" style="width: 10px; height: 10px;"></span>
                <span>${customText || `Offline Mode — Changes saved locally${pendingCount ? ` (${pendingCount} queued)` : ''}`}</span>
            `;
            return;
        }

        if (isSyncingQueue || pendingCount > 0) {
            banner.classList.remove('d-none', 'bg-warning', 'text-dark', 'bg-success');
            banner.classList.add('bg-primary', 'text-white');
            banner.innerHTML = `
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>${customText || `Online — Syncing ${pendingCount} offline change(s)...`}</span>
            `;
            return;
        }

        if (forceShow || customText) {
            banner.classList.remove('d-none', 'bg-warning', 'text-dark', 'bg-primary');
            banner.classList.add('bg-success', 'text-white');
            banner.innerHTML = `
                <span class="rounded-circle bg-light d-inline-block" style="width: 10px; height: 10px;"></span>
                <span>${customText || 'Back Online — All changes synced'}</span>
            `;
            hideOnlineBannerTimer = setTimeout(() => {
                banner.classList.add('d-none');
            }, 4000);
        } else {
            banner.classList.add('d-none');
        }
    }

    async function getAllStoredNotes() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(NOTES_STORE, 'readonly');
            const req = tx.objectStore(NOTES_STORE).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function getStoredNote(id) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(NOTES_STORE, 'readonly');
            const req = tx.objectStore(NOTES_STORE).get(String(id));
            req.onsuccess = () => resolve(req.result || null);
            req.onerror = () => reject(req.error);
        });
    }

    async function putStoredNote(note) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(NOTES_STORE, 'readwrite');
            tx.objectStore(NOTES_STORE).put({ ...note, id: String(note.id) });
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function deleteStoredNote(id) {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(NOTES_STORE, 'readwrite');
            tx.objectStore(NOTES_STORE).delete(String(id));
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function getAllQueueItems() {
        const db = await openDB();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readonly');
            const req = tx.objectStore(QUEUE_STORE).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function hasPendingSync() {
        const items = await getAllQueueItems();
        return items.length > 0;
    }

    async function snapshotFromDOM() {
        if (!navigator.onLine) return;
        const pending = await getAllQueueItems();
        if (pending.length > 0) return;

        const db = await openDB();
        const notesFromDom = [];

        document.querySelectorAll('.my-note-item').forEach((item, index) => {
            const openEl = item.querySelector('.note-open');
            const cardEl = item.querySelector('.note-card');
            if (!openEl) return;

            const isLocked = openEl.dataset.noteLocked === '1';
            const isPinned = Boolean(cardEl?.querySelector('.note-status-pinned'));
            const isShared = Boolean(cardEl?.querySelector('.note-status-shared'));
            const labelIds = (item.dataset.labelIds || '').split(',').filter(Boolean);
            const images = isLocked ? [] : JSON.parse(openEl.dataset.noteImages || '[]');

            notesFromDom.push({
                id: String(openEl.dataset.noteId),
                section: 'my',
                title: openEl.dataset.noteTitle || '',
                content: isLocked ? '' : (openEl.dataset.noteContent || ''),
                is_locked: isLocked,
                is_pinned: isPinned,
                is_shared: isShared,
                permission: 'owner',
                owner_name: '',
                owner_email: '',
                shared_meta: '',
                label_ids: isLocked ? [] : labelIds,
                images: images,
                pending_sync: false,
                order: index,
                updated_at: Date.now() - index
            });
        });

        document.querySelectorAll('.shared-note-item').forEach((item, index) => {
            const openEl = item.querySelector('.note-open');
            const cardEl = item.querySelector('.note-card');
            if (!openEl) return;

            const isLocked = openEl.dataset.noteLocked === '1';
            const isPinned = Boolean(cardEl?.querySelector('.note-status-pinned'));
            const images = isLocked ? [] : JSON.parse(openEl.dataset.noteImages || '[]');
            const metaText = item.querySelector('.small.text-muted.mb-2')?.innerHTML || '';
            const ownerEmail = item.querySelector('.card-footer small.text-muted')?.textContent || '';

            notesFromDom.push({
                id: `shared_${openEl.dataset.noteId}`,
                real_note_id: String(openEl.dataset.noteId),
                section: 'shared',
                title: openEl.dataset.noteTitle || '',
                content: isLocked ? '' : (openEl.dataset.noteContent || ''),
                is_locked: isLocked,
                is_pinned: isPinned,
                is_shared: true,
                permission: openEl.dataset.notePermission || 'read',
                owner_name: openEl.dataset.noteOwner || 'Unknown',
                owner_email: ownerEmail,
                shared_meta: metaText,
                label_ids: [],
                images: images,
                pending_sync: false,
                order: index,
                updated_at: Date.now() - index
            });
        });

        await new Promise((resolve, reject) => {
            const tx = db.transaction(NOTES_STORE, 'readwrite');
            const store = tx.objectStore(NOTES_STORE);
            store.clear();
            notesFromDom.forEach((n) => store.put(n));
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function saveNoteOffline({ id, title, content, labelIds = [], permission = 'owner', ownerName = '' }) {
        const isNew = !id;
        const noteId = isNew ? `offline_${Date.now()}` : String(id);
        const existing = await getStoredNote(noteId);

        if (existing?.is_locked) {
            throw new Error('Locked note cannot be edited offline.');
        }

        const record = {
            id: noteId,
            real_note_id: existing?.real_note_id || noteId,
            section: permission === 'owner' ? 'my' : 'shared',
            title: title || '',
            content: content || '',
            is_locked: false,
            is_pinned: existing?.is_pinned || false,
            is_shared: existing?.is_shared || permission !== 'owner',
            permission: permission,
            owner_name: existing?.owner_name || ownerName,
            owner_email: existing?.owner_email || '',
            shared_meta: existing?.shared_meta || '',
            label_ids: permission === 'owner' ? labelIds.map(String) : [],
            images: existing?.images || [],
            pending_sync: true,
            order: existing?.order ?? -Date.now(),
            updated_at: Date.now()
        };

        await putStoredNote(record);

        const db = await openDB();
        const queueItems = await getAllQueueItems();
        const existingQueue = queueItems.find((q) => String(q.noteId) === noteId && q.action !== 'delete');

        await new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readwrite');
            const store = tx.objectStore(QUEUE_STORE);

            if (existingQueue) {
                store.put({
                    ...existingQueue,
                    payload: {
                        title: record.title,
                        content: record.content,
                        label_ids: record.label_ids,
                        is_owner: permission === 'owner'
                    },
                    timestamp: Date.now()
                });
            } else {
                store.add({
                    action: isNew ? 'create' : 'update',
                    noteId: noteId,
                    payload: {
                        title: record.title,
                        content: record.content,
                        label_ids: record.label_ids,
                        is_owner: permission === 'owner'
                    },
                    timestamp: Date.now()
                });
            }

            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });

        await updateNetworkIndicator();
        return record;
    }

    async function deleteNoteOffline(id) {
        const noteId = String(id);
        const existing = await getStoredNote(noteId);

        if (existing?.is_locked) {
            throw new Error('Locked note cannot be deleted offline.');
        }

        await deleteStoredNote(noteId);

        const db = await openDB();
        const queueItems = await getAllQueueItems();
        const relatedItems = queueItems.filter((q) => String(q.noteId) === noteId);
        const wasCreatedOffline = noteId.startsWith('offline_') || relatedItems.some((q) => q.action === 'create');

        await new Promise((resolve, reject) => {
            const tx = db.transaction(QUEUE_STORE, 'readwrite');
            const store = tx.objectStore(QUEUE_STORE);

            relatedItems.forEach((item) => store.delete(item.queueId));

            if (!wasCreatedOffline) {
                store.add({
                    action: 'delete',
                    noteId: noteId,
                    payload: {},
                    timestamp: Date.now()
                });
            }

            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });

        await updateNetworkIndicator();
    }

    function getLabelNameMap() {
        const map = {};
        document.querySelectorAll('.label-filter-btn').forEach((btn) => {
            const lid = btn.dataset.labelId;
            if (lid) {
                map[String(lid)] = btn.textContent.trim().replace(/^#/, '');
            }
        });
        return map;
    }

    async function renderOfflineNotesToDOM() {
        const notesContainer = document.getElementById('notes-container');
        if (!notesContainer) return;

        const allNotes = await getAllStoredNotes();
        const myNotes = allNotes
            .filter((n) => n.section === 'my')
            .sort((a, b) => (b.is_pinned - a.is_pinned) || (a.order - b.order));
        const labelMap = getLabelNameMap();
        const isListView = localStorage.getItem('notes_view_mode') === 'list';
        const colClass = isListView ? 'view-list' : 'col-md-4 col-sm-6';

        const noResultsEl = document.getElementById('my-notes-no-results');
        notesContainer.querySelectorAll('.my-note-item, .offline-empty-box').forEach((el) => el.remove());

        if (myNotes.length === 0) {
            const emptyDiv = document.createElement('div');
            emptyDiv.className = 'col-12 offline-empty-box';
            emptyDiv.innerHTML = `
                <div class="empty-state text-center">
                    <h2 class="h5 mb-2">No notes yet</h2>
                    <p class="text-muted mb-3">Create a note offline and it will sync automatically once online.</p>
                    <button type="button" class="btn btn-primary" onclick="openNoteModal()">Create a note</button>
                </div>
            `;
            notesContainer.insertBefore(emptyDiv, noResultsEl);
        } else {
            myNotes.forEach((note) => {
                const wrapper = document.createElement('div');
                wrapper.className = `note-item my-note-item ${colClass} mb-4`;
                wrapper.dataset.labelIds = (note.label_ids || []).join(',');

                const labelsHtml = (!note.is_locked && note.label_ids?.length)
                    ? `<div class="d-flex flex-wrap gap-1 mt-2">${note.label_ids.map((lid) =>
                        `<span class="badge bg-secondary bg-opacity-25 text-body fw-normal">#${escapeHtml(labelMap[lid] || lid)}</span>`
                    ).join('')}</div>`
                    : '';

                const imagesHtml = (!note.is_locked && note.images?.length)
                    ? `<div class="d-flex flex-wrap gap-1 mt-2 mb-2">${note.images.slice(0, 3).map((img) =>
                        `<img src="${escapeHtml(img.url)}" alt="${escapeHtml(img.original_name || 'Attachment')}" class="rounded border" style="width: 64px; height: 64px; object-fit: cover;">`
                    ).join('')}</div>`
                    : '';

                wrapper.innerHTML = `
                    <div class="card h-100 shadow-sm border-0 note-card ${note.is_pinned ? 'bg-warning bg-opacity-10 border border-warning' : ''}">
                        <div class="card-body note-open"
                             role="button"
                             tabindex="0"
                             aria-label="Open note: ${escapeHtml(note.title || 'Untitled')}"
                             data-note-id="${escapeHtml(note.id)}"
                             data-note-title="${escapeHtml(note.title)}"
                             data-note-content="${note.is_locked ? '' : escapeHtml(note.content)}"
                             data-note-locked="${note.is_locked ? '1' : '0'}"
                             data-note-permission="owner"
                             data-note-labels='${JSON.stringify(note.is_locked ? [] : (note.label_ids || []))}'
                             data-note-images='${JSON.stringify(note.is_locked ? [] : (note.images || []))}'>
                            <div class="float-end d-flex flex-wrap gap-1">
                                ${note.pending_sync ? `<span class="badge bg-warning text-dark">Pending sync</span>` : ''}
                                ${note.is_locked ? `<span class="note-status-icon note-status-locked" title="Password protected"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 7V5a4.5 4.5 0 0 1 9 0v2h.5A1 1 0 0 1 14 8v6a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1h.5Zm1.5 0h6V5a3 3 0 0 0-6 0v2Zm3 2.2a1.3 1.3 0 0 0-.8 2.32V13h1.6v-1.48A1.3 1.3 0 0 0 8 9.2Z"/></svg></span>` : ''}
                                ${note.is_pinned ? `<span class="note-status-icon note-status-pinned" title="Pinned note"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m9.2 1.1 5.7 5.7-.9.9-2-.2-2.7 2.7.5 2.7-.8.8-2.8-2.8-3.8 3.8-.9-.9 3.8-3.8-2.8-2.8.8-.8 2.7.5 2.7-2.7-.2-2 .9-.9Z"/></svg></span>` : ''}
                            </div>
                            <h5 class="card-title fw-bold">${escapeHtml(note.title || 'Untitled')}</h5>
                            ${note.is_locked
                                ? `<p class="card-text text-muted fst-italic">This note is password protected.</p>`
                                : `<p class="card-text text-muted text-truncate">${escapeHtml(note.content)}</p>${imagesHtml}${labelsHtml}`
                            }
                        </div>
                        <div class="card-footer bg-transparent border-0 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger border-0 note-delete" data-note-id="${escapeHtml(note.id)}" title="Delete">
                                Delete
                            </button>
                        </div>
                    </div>
                `;
                notesContainer.insertBefore(wrapper, noResultsEl);
            });
        }

        const myBadge = document.querySelector('#tab-my-notes .badge');
        if (myBadge) myBadge.textContent = String(myNotes.length);

        if (typeof window.bindNoteCardEvents === 'function') {
            window.bindNoteCardEvents();
        }
        if (typeof window.applyFilters === 'function') {
            window.applyFilters();
        }
    }

    async function syncQueue() {
        if (!navigator.onLine || isSyncingQueue) return;

        const queue = await getAllQueueItems();
        if (queue.length === 0) {
            await updateNetworkIndicator();
            return;
        }

        isSyncingQueue = true;
        await updateNetworkIndicator();

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const db = await openDB();
        let syncedCount = 0;

        try {
            for (const item of queue) {
                if (!navigator.onLine) break;

                if (item.action === 'create' || item.action === 'update') {
                    const isCreate = item.action === 'create';
                    const targetId = String(item.noteId).replace(/^shared_/, '');
                    const url = isCreate ? '/notes' : `/notes/${targetId}`;

                    const formData = new FormData();
                    if (!isCreate) formData.append('_method', 'PUT');
                    formData.append('title', item.payload.title || '');
                    formData.append('content', item.payload.content || '');

                    if (item.payload.is_owner) {
                        formData.append('sync_labels', '1');
                        (item.payload.label_ids || []).forEach((lid) => {
                            if (!String(lid).startsWith('offline_')) {
                                formData.append('label_ids[]', lid);
                            }
                        });
                    }

                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        },
                        body: formData
                    });

                    if (res.ok || res.status === 404 || res.status === 423) {
                        await new Promise((resolve) => {
                            const tx = db.transaction(QUEUE_STORE, 'readwrite');
                            tx.objectStore(QUEUE_STORE).delete(item.queueId);
                            tx.oncomplete = resolve;
                        });
                        if (isCreate) {
                            await deleteStoredNote(item.noteId);
                        }
                        if (res.ok) syncedCount++;
                    }
                } else if (item.action === 'delete') {
                    const res = await fetch(`/notes/${item.noteId}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token
                        }
                    });

                    if (res.ok || res.status === 404 || res.status === 423) {
                        await new Promise((resolve) => {
                            const tx = db.transaction(QUEUE_STORE, 'readwrite');
                            tx.objectStore(QUEUE_STORE).delete(item.queueId);
                            tx.oncomplete = resolve;
                        });
                        if (res.ok) syncedCount++;
                    }
                }
            }
        } catch (err) {
            console.warn('Auto-sync paused due to connection error:', err);
        } finally {
            isSyncingQueue = false;
            const remaining = await getAllQueueItems();

            if (remaining.length === 0 && syncedCount > 0) {
                await updateNetworkIndicator(`Back Online — Synced ${syncedCount} offline change(s)!`, true);
                window.showAppToast?.(`Synced ${syncedCount} offline change(s) to database.`);
                setTimeout(() => {
                    if (navigator.onLine) {
                        window.location.href = '/notes';
                    }
                }, 1200);
            } else {
                await updateNetworkIndicator();
            }
        }
    }

    window.addEventListener('offline', () => {
        updateNetworkIndicator('Offline Mode — You are disconnected. Changes will be saved locally.', true);
    });

    window.addEventListener('online', async () => {
        await updateNetworkIndicator('Back Online — Checking offline queue...', true);
        await syncQueue();
    });

    document.addEventListener('DOMContentLoaded', async () => {
        await updateNetworkIndicator();
        if (navigator.onLine) {
            await warmAppCache();
            const pending = await hasPendingSync();
            if (pending) {
                await syncQueue();
            } else {
                await snapshotFromDOM();
            }
        } else {
            await renderOfflineNotesToDOM();
        }
    });

    window.OfflineNotes = {
        saveNoteOffline,
        deleteNoteOffline,
        renderOfflineNotesToDOM,
        syncQueue,
        hasPendingSync,
        updateNetworkIndicator
    };
})();