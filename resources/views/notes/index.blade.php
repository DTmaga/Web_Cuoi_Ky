@extends('layouts.app')

@section('content')
<div class="container">
    <!-- Thanh Công Cụ: Tìm kiếm & Đổi Giao Diện -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-6 mb-2 mb-md-0">
            <!-- Tìm kiếm trực tiếp (Live Search) -->
            <input type="text" id="live-search" class="form-control shadow-sm" placeholder="Search notes...">
        </div>
        <div class="col-md-6 text-md-end">
            <!-- Nút chuyển đổi Grid/List -->
            <button type="button" class="btn btn-light shadow-sm me-2" id="btn-grid" onclick="setView('grid')" title="Grid View" aria-label="Grid View">
                Grid
            </button>
            <button type="button" class="btn btn-light shadow-sm me-3" id="btn-list" onclick="setView('list')" title="List View" aria-label="List View">
                List
            </button>
            
            <!-- Nút Tạo Ghi Chú mới -->
            <button type="button" class="btn btn-primary shadow-sm" onclick="openNoteModal()">
                New Note
            </button>
        </div>
    </div>

    <!-- Khu vực hiển thị danh sách ghi chú -->
    <div class="row" id="notes-container">
        @forelse($notes as $note)
            <!-- Mặc định dùng col-md-4 để làm Grid View -->
            <div class="note-item col-md-4 col-sm-6 mb-4">
                <div class="card h-100 shadow-sm border-0 note-card {{ $note->is_pinned ? 'bg-warning bg-opacity-10 border border-warning' : '' }}">
                    <div class="card-body note-open" data-note-id="{{ $note->id }}" data-note-title="{{ $note->title }}" data-note-content="{{ $note->is_locked ? '' : $note->content }}" data-note-locked="{{ $note->is_locked ? '1' : '0' }}">
                        @if($note->is_pinned)
                            <span class="badge bg-warning text-dark float-end">Pinned</span>
                        @endif
                        @if($note->is_locked)
                            <span class="badge bg-secondary float-end me-1">Locked</span>
                        @endif
                        <h5 class="card-title fw-bold">{{ $note->title ?: 'Untitled' }}</h5>
                        @if($note->is_locked)
                            <p class="card-text text-muted fst-italic">This note is password protected.</p>
                        @else
                            <p class="card-text text-muted text-truncate">{{ $note->content }}</p>
                        @endif
                    </div>
                    <div class="card-footer bg-transparent border-0 text-end">
                        <div class="dropdown d-inline-block">
                            <button type="button" class="btn btn-sm btn-outline-secondary border-0 dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Password protection">
                                Password
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @if($note->is_locked)
                                    <li><button type="button" class="dropdown-item note-password-action" data-action="change" data-note-id="{{ $note->id }}">Change password</button></li>
                                    <li><button type="button" class="dropdown-item note-password-action" data-action="disable" data-note-id="{{ $note->id }}">Remove password</button></li>
                                @else
                                    <li><button type="button" class="dropdown-item note-password-action" data-action="enable" data-note-id="{{ $note->id }}">Set password</button></li>
                                @endif
                            </ul>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger border-0 note-delete" data-note-id="{{ $note->id }}" title="Delete">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center text-muted mt-5">
                <p class="mt-2">No notes yet. Create your first note!</p>
            </div>
        @endforelse
    </div>
</div>

<!-- Cửa sổ dùng chung cho Thêm và Sửa (Giao diện giống Google Keep) -->
<div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-body p-0">
        <form id="noteForm">
            <input type="hidden" id="note-id" name="id">
            <div class="p-3 pb-0">
                <input type="text" class="form-control fw-bold border-0 fs-5 shadow-none" id="note-title" name="title" placeholder="Title..." required>
            </div>
            <div class="p-3 pt-2">
                <textarea class="form-control border-0 shadow-none" id="note-content" name="content" rows="8" placeholder="Take a note..."></textarea>
            </div>
        </form>
      </div>
      <div class="modal-footer bg-light border-0 d-flex justify-content-between align-items-center">
          <small class="text-muted" id="save-status">
             Saved automatically
          </small>
          <button type="button" class="btn btn-dark" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Note password dialog (enable, unlock, change, disable) -->
<div class="modal fade" id="notePasswordModal" tabindex="-1" aria-labelledby="notePasswordTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="notePasswordForm" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="notePasswordTitle">Note password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-danger d-none" id="np-error" role="alert"></div>
          <div class="mb-3" id="np-row-current">
            <label for="np-current" class="form-label">Current password</label>
            <input type="password" class="form-control" id="np-current" name="current_password" autocomplete="off">
          </div>
          <div class="mb-3" id="np-row-password">
            <label for="np-password" class="form-label" id="np-password-label">Password</label>
            <input type="password" class="form-control" id="np-password" name="password" autocomplete="off">
          </div>
          <div class="mb-3" id="np-row-confirm">
            <label for="np-confirm" class="form-label">Confirm password</label>
            <input type="password" class="form-control" id="np-confirm" name="password_confirmation" autocomplete="off">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="np-submit">Confirm</button>
        </div>
      </form>
    </div>
  </div>
</div>

<style>
    /* CSS cho hiệu ứng hover và dạng List */
    .note-card { transition: all 0.2s ease-in-out; cursor: pointer; }
    .note-card:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
    textarea { resize: none; }

    /* User preferences: default note color and note font size (set on <body> by the layout) */
    .note-card { background-color: var(--note-bg, #ffffff); color: var(--note-fg, #212529); }
    .note-card .text-muted { color: inherit !important; opacity: .75; }
    .note-card .card-text, #note-content { font-size: var(--note-font-size, 0.9rem); }
    #noteModal .modal-content { background-color: var(--note-bg, #ffffff); color: var(--note-fg, #212529); }
    #noteModal .form-control { background-color: transparent; color: inherit; }
    #noteModal .form-control::placeholder { color: inherit; opacity: .55; }
    .form-control:focus { outline: none; box-shadow: none; }
    
    /* Class CSS này sẽ được JavaScript kích hoạt khi bấm nút List View */
    .view-list { width: 100% !important; flex: 0 0 auto; }
</style>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let autoSaveTimer = null;
    let isSaving = false;
    let hasPendingSave = false;
    let openedLockedNoteId = null;
    let activeSave = Promise.resolve();

    function setStatus(html) {
        const el = document.getElementById('save-status');
        if (el) el.innerHTML = html;
    }

    function openNoteModal(id = '', title = '', content = '') {
        document.getElementById('note-id').value = id;
        document.getElementById('note-title').value = title;
        document.getElementById('note-content').value = content;
        setStatus('Saved automatically');

        const modalEl = document.getElementById('noteModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function scheduleAutoSave() {
        setStatus('Saving...');
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(saveNoteNow, 600);
    }

    function saveNoteNow() {
        if (isSaving) {
            hasPendingSave = true;
            return activeSave;
        }

        activeSave = runSaveLoop();
        return activeSave;
    }

    async function runSaveLoop() {
        isSaving = true;
        try {
            do {
                hasPendingSave = false;
                await performSave();
            } while (hasPendingSave);
        } finally {
            isSaving = false;
        }
    }

    async function performSave() {
        const idInput = document.getElementById('note-id');
        const title = document.getElementById('note-title').value;
        const content = document.getElementById('note-content').value;

        if (!idInput.value && title.trim() === '' && content.trim() === '') {
            setStatus('Ready');
            return;
        }

        const isUpdate = Boolean(idInput.value);
        const url = isUpdate ? `/notes/${idInput.value}` : `/notes`;
        const method = isUpdate ? 'PUT' : 'POST';

        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ title, content })
            });

            if (!res.ok) throw new Error('Request failed');
            const data = await res.json();

            if (data.note && data.note.id) {
                idInput.value = data.note.id;
            }
            setStatus(hasPendingSave ? 'Saving...' : 'Saved');
        } catch (err) {
            console.error(err);
            setStatus('Save failed');
        }
    }

    document.getElementById('noteForm').addEventListener('submit', function (e) {
        e.preventDefault();
        clearTimeout(autoSaveTimer);
        saveNoteNow();
    });

    document.querySelectorAll('.note-open').forEach(el => {
        el.addEventListener('click', () => {
            if (el.dataset.noteLocked === '1') {
                promptNotePassword('unlock', el.dataset.noteId, data => {
                    openedLockedNoteId = data.note.id;
                    openNoteModal(data.note.id, data.note.title ?? '', data.note.content ?? '');
                });
                return;
            }
            openNoteModal(el.dataset.noteId, el.dataset.noteTitle, el.dataset.noteContent);
        });
    });

    document.querySelectorAll('.note-delete').forEach(el => {
        el.addEventListener('click', () => {
            const card = el.closest('.note-card');
            const isLocked = card.querySelector('.note-open').dataset.noteLocked === '1';
            if (isLocked) {
                promptNotePassword('unlock', el.dataset.noteId, async () => {
                    const isDeleted = await confirmDelete(el.dataset.noteId);
                    if (!isDeleted) await relockNote(el.dataset.noteId);
                });
                return;
            }
            confirmDelete(el.dataset.noteId);
        });
    });

    document.querySelectorAll('.note-password-action').forEach(el => {
        el.addEventListener('click', () => {
            promptNotePassword(el.dataset.action, el.dataset.noteId, () => {
                window.location.href = '/notes';
            });
        });
    });

    // Note password dialog -------------------------------------------------
    const passwordModalEl = document.getElementById('notePasswordModal');
    const passwordForm = document.getElementById('notePasswordForm');
    let passwordDialog = null;

    const passwordModes = {
        enable: { title: 'Set note password', url: id => `/notes/${id}/password`, method: 'POST', fields: ['password', 'confirm'], passwordLabel: 'Password', submit: 'Set password' },
        unlock: { title: 'Enter note password', url: id => `/notes/${id}/unlock`, method: 'POST', fields: ['password'], passwordLabel: 'Note password', submit: 'Unlock' },
        change: { title: 'Change note password', url: id => `/notes/${id}/password`, method: 'PUT', fields: ['current', 'password', 'confirm'], passwordLabel: 'New password', submit: 'Change password' },
        disable: { title: 'Remove note password', url: id => `/notes/${id}/password`, method: 'DELETE', fields: ['current'], passwordLabel: 'Password', submit: 'Remove password' },
    };

    function promptNotePassword(mode, noteId, onSuccess) {
        const config = passwordModes[mode];
        passwordDialog = { config, noteId, onSuccess };

        document.getElementById('notePasswordTitle').textContent = config.title;
        document.getElementById('np-password-label').textContent = config.passwordLabel;
        document.getElementById('np-submit').textContent = config.submit;
        ['current', 'password', 'confirm'].forEach(name => {
            document.getElementById(`np-row-${name}`).classList.toggle('d-none', !config.fields.includes(name));
        });
        showPasswordError('');

        bootstrap.Modal.getOrCreateInstance(passwordModalEl).show();
    }

    function showPasswordError(message) {
        const el = document.getElementById('np-error');
        el.textContent = message;
        el.classList.toggle('d-none', message === '');
    }

    passwordModalEl.addEventListener('shown.bs.modal', () => {
        const firstVisible = passwordModalEl.querySelector('.mb-3:not(.d-none) input');
        if (firstVisible) firstVisible.focus();
    });

    passwordModalEl.addEventListener('hidden.bs.modal', () => {
        passwordForm.reset();
        showPasswordError('');
    });

    passwordForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!passwordDialog) return;

        const { config, noteId, onSuccess } = passwordDialog;
        const body = {};
        const fieldNames = { current: 'current_password', password: 'password', confirm: 'password_confirmation' };
        config.fields.forEach(name => {
            body[fieldNames[name]] = document.getElementById(`np-${name}`).value;
        });

        const submitBtn = document.getElementById('np-submit');
        submitBtn.disabled = true;
        showPasswordError('');

        try {
            const res = await fetch(config.url(noteId), {
                method: config.method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(body)
            });
            const data = await res.json().catch(() => ({}));

            if (res.status === 429) {
                showPasswordError('Too many attempts. Please wait a minute and try again.');
                return;
            }
            if (res.status === 422) {
                const messages = Object.values(data.errors || {}).flat();
                showPasswordError(messages[0] || 'Please check the entered values.');
                return;
            }
            if (!res.ok) throw new Error('Request failed');

            passwordDialog = null;
            passwordModalEl.addEventListener('hidden.bs.modal', () => onSuccess(data), { once: true });
            bootstrap.Modal.getInstance(passwordModalEl).hide();
        } catch (err) {
            console.error(err);
            showPasswordError('Something went wrong. Please try again.');
        } finally {
            submitBtn.disabled = false;
        }
    });

    document.getElementById('note-title').addEventListener('input', scheduleAutoSave);
    document.getElementById('note-content').addEventListener('input', scheduleAutoSave);

    document.getElementById('noteModal').addEventListener('hidden.bs.modal', async () => {
        clearTimeout(autoSaveTimer);
        await saveNoteNow();
        await relockNote(openedLockedNoteId);
        openedLockedNoteId = null;
        window.location.href = '/notes';
    });

    document.getElementById('live-search').addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.note-item').forEach(item => {
            const text = item.innerText.toLowerCase();
            item.style.display = text.includes(q) ? '' : 'none';
        });
    });

    function setView(type) {
        const items = document.querySelectorAll('.note-item');
        items.forEach(item => {
            if (type === 'list') {
                item.classList.add('view-list');
                item.classList.remove('col-md-4', 'col-sm-6');
            } else {
                item.classList.remove('view-list');
                item.classList.add('col-md-4', 'col-sm-6');
            }
        });
    }

    async function relockNote(id) {
        if (!id) return;
        try {
            await fetch(`/notes/${id}/lock`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
        } catch (err) {
            console.error(err);
        }
    }

    async function confirmDelete(id) {
        if (!confirm("Are you sure you want to delete this note? This action cannot be undone.")) {
            return false;
        }

        try {
            const res = await fetch(`/notes/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            if (!res.ok) throw new Error('Delete failed');
            window.location.href = '/notes';
            return true;
        } catch (err) {
            alert("Could not delete note.");
            return false;
        }
    }
</script>
@endsection