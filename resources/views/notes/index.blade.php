@extends('layouts.app')

@section('content')
<div class="container">
    <!-- Thông báo nổi bật trong ứng dụng khi có người chia sẻ ghi chú -->
    @if($unreadNotifications->isNotEmpty())
        <div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert" id="share-notifications-banner">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <strong>New Shared Notes:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach($unreadNotifications as $notif)
                            <li>
                                {{ $notif->data['message'] ?? 'A note was shared with you.' }}
                            </li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="btn btn-sm btn-outline-dark flex-shrink-0" onclick="markNotificationsRead()">
                    Mark as read
                </button>
            </div>
        </div>
    @endif

    <!-- Thanh chuyển đổi giữa Ghi chú của tôi và Ghi chú được chia sẻ -->
    <ul class="nav nav-pills mb-3 gap-2" id="notes-tabs">
        <li class="nav-item">
            <button type="button" class="nav-link active" id="tab-my-notes" onclick="switchSection('my')">
                My Notes <span class="badge bg-light text-dark ms-1">{{ $notes->count() }}</span>
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link" id="tab-shared-notes" onclick="switchSection('shared')">
                Shared With Me <span class="badge bg-secondary ms-1">{{ $sharedNotes->count() }}</span>
            </button>
        </li>
    </ul>

    <!-- Thanh Công Cụ: Tìm kiếm & Đổi Giao Diện -->
    <div class="row mb-3 align-items-center">
        <div class="col-md-6 mb-2 mb-md-0">
            <input type="text" id="live-search" class="form-control shadow-sm" placeholder="Search notes...">
        </div>
        <div class="col-md-6 text-md-end">
            <button type="button" class="btn btn-light shadow-sm me-2" id="btn-grid" onclick="setView('grid')" title="Grid View" aria-label="Grid View">
                Grid
            </button>
            <button type="button" class="btn btn-light shadow-sm me-3" id="btn-list" onclick="setView('list')" title="List View" aria-label="List View">
                List
            </button>

            <button type="button" class="btn btn-primary shadow-sm" id="btn-new-note" onclick="openNoteModal()">
                New Note
            </button>
        </div>
    </div>

    <!-- KHU VỰC 1: MY NOTES -->
    <div id="section-my-notes">
        <!-- Thanh Lọc & Quản Lý Nhãn (Labels) -->
        <div class="d-flex flex-wrap align-items-center gap-2 mb-4" id="label-filter-bar">
            <button type="button"
                    class="btn btn-sm rounded-pill label-filter-btn {{ empty($selectedLabelId) ? 'btn-dark active' : 'btn-outline-secondary' }}"
                    data-label-id=""
                    onclick="filterByLabel('')">
                All Notes
            </button>

            @foreach($labels as $label)
                <button type="button"
                        class="btn btn-sm rounded-pill label-filter-btn {{ (string)$selectedLabelId === (string)$label->id ? 'btn-dark active' : 'btn-outline-secondary' }}"
                        data-label-id="{{ $label->id }}"
                        onclick="filterByLabel('{{ $label->id }}')">
                    #{{ $label->name }}
                </button>
            @endforeach

            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill ms-auto" data-bs-toggle="modal" data-bs-target="#manageLabelsModal">
                Manage Labels
            </button>
        </div>

        <div class="row" id="notes-container">
            @forelse($notes as $note)
                <div class="note-item my-note-item col-md-4 col-sm-6 mb-4" data-label-ids="{{ $note->labels->pluck('id')->implode(',') }}">
                    <div class="card h-100 shadow-sm border-0 note-card {{ $note->is_pinned ? 'bg-warning bg-opacity-10 border border-warning' : '' }}">
                        <div class="card-body note-open"
                             data-note-id="{{ $note->id }}"
                             data-note-title="{{ $note->title }}"
                             data-note-content="{{ $note->is_locked ? '' : $note->content }}"
                             data-note-locked="{{ $note->is_locked ? '1' : '0' }}"
                             data-note-permission="owner"
                             data-note-labels='@json($note->is_locked ? [] : $note->labels->pluck("id"))'
                             data-note-images='@json($note->is_locked ? [] : $note->images->map(fn($img) => ["id" => $img->id, "url" => $img->url, "original_name" => $img->original_name]))'>
                            <div class="float-end d-flex flex-wrap gap-1">
                                @if($note->shares->isNotEmpty())
                                    <span class="badge bg-info text-dark" title="Shared with {{ $note->shares->count() }} user(s)">
                                        Shared ({{ $note->shares->count() }})
                                    </span>
                                @endif
                                @if($note->is_locked)
                                    <span class="badge bg-secondary" title="Password protected">Locked</span>
                                @endif
                                @if($note->is_pinned)
                                    <span class="badge bg-warning text-dark" title="Pinned note">Pinned</span>
                                @endif
                            </div>

                            <h5 class="card-title fw-bold">{{ $note->title ?: 'Untitled' }}</h5>

                            @if($note->is_locked)
                                <p class="card-text text-muted fst-italic">This note is password protected.</p>
                            @else
                                <p class="card-text text-muted text-truncate">{{ $note->content }}</p>

                                @if($note->images->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mt-2 mb-2">
                                        @foreach($note->images->take(3) as $img)
                                            <img src="{{ $img->url }}"
                                                 alt="{{ $img->original_name ?? 'Note attachment' }}"
                                                 class="rounded border"
                                                 style="width: 64px; height: 64px; object-fit: cover;">
                                        @endforeach
                                        @if($note->images->count() > 3)
                                            <span class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-dark fw-semibold"
                                                  style="width: 64px; height: 64px; font-size: 0.85rem;">
                                                +{{ $note->images->count() - 3 }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if($note->labels->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        @foreach($note->labels as $noteLabel)
                                            <span class="badge bg-secondary bg-opacity-25 text-body fw-normal">#{{ $noteLabel->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                        <div class="card-footer bg-transparent border-0 text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary border-0 note-share-btn"
                                    data-note-id="{{ $note->id }}"
                                    data-note-title="{{ $note->title ?: 'Untitled' }}"
                                    title="Share note">
                                Share
                            </button>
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

    <!-- KHU VỰC 2: SHARED WITH ME -->
    <div id="section-shared-notes" class="d-none">
        <div class="row" id="shared-notes-container">
            @forelse($sharedNotes as $share)
                @php($sNote = $share->note)
                <div class="note-item shared-note-item col-md-4 col-sm-6 mb-4">
                    <div class="card h-100 shadow-sm border-0 note-card">
                        <div class="card-body note-open"
                             data-note-id="{{ $sNote->id }}"
                             data-note-title="{{ $sNote->title }}"
                             data-note-content="{{ $sNote->is_locked ? '' : $sNote->content }}"
                             data-note-locked="{{ $sNote->is_locked ? '1' : '0' }}"
                             data-note-permission="{{ $share->permission }}"
                             data-note-owner="{{ $share->owner?->name ?? 'Unknown' }}"
                             data-note-labels='@json($sNote->is_locked ? [] : $sNote->labels->pluck("id"))'
                             data-note-images='@json($sNote->is_locked ? [] : $sNote->images->map(fn($img) => ["id" => $img->id, "url" => $img->url, "original_name" => $img->original_name]))'>
                            <div class="float-end d-flex flex-wrap gap-1">
                                <span class="badge {{ $share->permission === 'edit' ? 'bg-success' : 'bg-info text-dark' }}">
                                    {{ $share->permission === 'edit' ? 'Can Edit' : 'Read-only' }}
                                </span>
                                @if($sNote->is_locked)
                                    <span class="badge bg-secondary">Locked</span>
                                @endif
                            </div>

                            <h5 class="card-title fw-bold">{{ $sNote->title ?: 'Untitled' }}</h5>

                            <div class="small text-muted mb-2">
                                Shared by <strong>{{ $share->owner?->name ?? 'Unknown' }}</strong>
                                @if($share->shared_at)
                                    &bull; {{ $share->shared_at->format('M d, Y H:i') }}
                                @endif
                            </div>

                            @if($sNote->is_locked)
                                <p class="card-text text-muted fst-italic">This shared note is password protected.</p>
                            @else
                                <p class="card-text text-muted text-truncate">{{ $sNote->content }}</p>

                                @if($sNote->images->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1 mt-2 mb-2">
                                        @foreach($sNote->images->take(3) as $img)
                                            <img src="{{ $img->url }}"
                                                 alt="{{ $img->original_name ?? 'Note attachment' }}"
                                                 class="rounded border"
                                                 style="width: 64px; height: 64px; object-fit: cover;">
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>
                        <div class="card-footer bg-transparent border-0 d-flex justify-content-between align-items-center">
                            <small class="text-muted">{{ $share->owner?->email }}</small>
                            <span class="badge bg-light text-dark border">Shared</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted mt-5">
                    <p class="mt-2">No notes have been shared with you yet.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Cửa sổ dùng chung cho Thêm, Sửa và Cộng tác Real-time -->
<div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-body p-0">
        <!-- Thanh thông báo chế độ chia sẻ / cộng tác real-time -->
        <div id="collab-banner" class="px-3 py-2 bg-primary bg-opacity-10 border-bottom d-none justify-content-between align-items-center small">
            <span id="collab-info" class="fw-semibold"></span>
            <span id="realtime-indicator" class="badge bg-success d-none">Live Sync Active</span>
        </div>

        <form id="noteForm" enctype="multipart/form-data">
            <input type="hidden" id="note-id" name="id">
            <div class="p-3 pb-0">
                <input type="text" class="form-control fw-bold border-0 fs-5 shadow-none" id="note-title" name="title" placeholder="Title..." required>
            </div>
            <div class="p-3 pt-2 pb-2">
                <textarea class="form-control border-0 shadow-none" id="note-content" name="content" rows="7" placeholder="Take a note..."></textarea>
            </div>

            <!-- Khu vực Ảnh đính kèm trong Modal -->
            <div class="px-3 pb-2" id="modal-images-section">
                <div class="d-flex flex-wrap gap-2 mb-2" id="note-images-preview"></div>
                <div id="modal-image-upload-controls">
                    <label for="note-images-input" class="btn btn-sm btn-outline-secondary">
                        + Attach Images
                    </label>
                    <input type="file" id="note-images-input" name="images[]" accept="image/*" multiple class="d-none">
                    <small class="text-muted ms-2">JPG, PNG, GIF, WEBP (max 5MB each)</small>
                </div>
            </div>

            <!-- Khu vực Chọn Nhãn trong Modal (chỉ chủ sở hữu mới chỉnh nhãn cá nhân) -->
            <div class="px-3 pb-3 pt-2 border-top border-opacity-10" id="modal-labels-section">
                <div class="small fw-semibold mb-2 opacity-75">Labels:</div>
                <div class="d-flex flex-wrap gap-2" id="note-modal-labels">
                    @forelse($labels as $label)
                        <div class="form-check form-check-inline m-0">
                            <input class="form-check-input note-label-checkbox"
                                   type="checkbox"
                                   id="modal-label-{{ $label->id }}"
                                   value="{{ $label->id }}">
                            <label class="form-check-label badge bg-secondary bg-opacity-25 text-body fw-normal py-1 px-2"
                                   for="modal-label-{{ $label->id }}"
                                   style="cursor: pointer;">
                                #{{ $label->name }}
                            </label>
                        </div>
                    @empty
                        <span class="small text-muted">No labels yet. Click "Manage Labels" to create one.</span>
                    @endforelse
                </div>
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

<!-- Cửa sổ Chia Sẻ Ghi Chú (Share Note Modal) -->
<div class="modal fade" id="shareNoteModal" tabindex="-1" aria-labelledby="shareNoteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="shareNoteTitle">Share Note</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger d-none" id="share-error" role="alert"></div>
        <div class="alert alert-success d-none" id="share-success" role="alert"></div>

        <form id="shareNoteForm" class="mb-3">
            <input type="hidden" id="share-note-id">
            <div class="mb-2">
                <label for="share-email" class="form-label small fw-semibold">Recipient Email</label>
                <input type="email" class="form-control" id="share-email" placeholder="colleague@example.com" required>
            </div>
            <div class="d-flex gap-2">
                <select class="form-select" id="share-permission">
                    <option value="read">Read-only</option>
                    <option value="edit">Can Edit</option>
                </select>
                <button type="submit" class="btn btn-primary flex-shrink-0" id="share-submit-btn">Share</button>
            </div>
        </form>

        <hr>
        <div class="small fw-semibold mb-2">People with access:</div>
        <div id="shared-users-list" class="d-flex flex-column gap-2">
            <p class="text-muted small mb-0">Loading...</p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal" onclick="window.location.href='/notes'">Done</button>
      </div>
    </div>
  </div>
</div>

<!-- Cửa sổ Quản Lý Nhãn (Manage Labels Modal) -->
<div class="modal fade" id="manageLabelsModal" tabindex="-1" aria-labelledby="manageLabelsTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="manageLabelsTitle">Manage Labels</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-danger d-none" id="label-error" role="alert"></div>

        <form id="createLabelForm" class="d-flex gap-2 mb-3">
            <input type="text" id="new-label-name" class="form-control" placeholder="New label name..." maxlength="50" required>
            <button type="submit" class="btn btn-primary flex-shrink-0">Add</button>
        </form>

        <div id="manage-labels-list" class="d-flex flex-column gap-2">
            @forelse($labels as $label)
                <div class="d-flex align-items-center gap-2 label-manage-row" data-label-id="{{ $label->id }}">
                    <input type="text" class="form-control form-control-sm label-edit-input" value="{{ $label->name }}" maxlength="50">
                    <button type="button" class="btn btn-sm btn-outline-success label-save-btn">Save</button>
                    <button type="button" class="btn btn-sm btn-outline-danger label-delete-btn">Delete</button>
                </div>
            @empty
                <p class="text-muted small mb-0" id="no-labels-msg">No labels created yet.</p>
            @endforelse
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-dark" data-bs-dismiss="modal" onclick="window.location.href='/notes'">Done</button>
      </div>
    </div>
  </div>
</div>

<!-- Note password dialog -->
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
    .note-card { transition: all 0.2s ease-in-out; cursor: pointer; }
    .note-card:hover { transform: translateY(-3px); box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important; }
    textarea { resize: none; }

    .note-card { background-color: var(--note-bg, #ffffff); color: var(--note-fg, #212529); }
    .note-card .text-muted { color: inherit !important; opacity: .75; }
    .note-card .card-text, #note-content { font-size: var(--note-font-size, 0.9rem); }
    #noteModal .modal-content { background-color: var(--note-bg, #ffffff); color: var(--note-fg, #212529); }
    #noteModal .form-control { background-color: transparent; color: inherit; }
    #noteModal .form-control::placeholder { color: inherit; opacity: .55; }
    .form-control:focus { outline: none; box-shadow: none; }

    .view-list { width: 100% !important; flex: 0 0 auto; }
    .view-list .note-card .card-text { white-space: normal; }
</style>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const VIEW_STORAGE_KEY = 'notes_view_mode';
    let autoSaveTimer = null;
    let isSaving = false;
    let hasPendingSave = false;
    let openedLockedNoteId = null;
    let activeSave = Promise.resolve();
    let activeLabelFilter = @json((string)($selectedLabelId ?? ''));
    let currentModalImages = [];
    let currentPermission = 'owner';
    let subscribedNoteChannel = null;
    let activeSection = 'my';

    function setStatus(html) {
        const el = document.getElementById('save-status');
        if (el) el.innerHTML = html;
    }

    function switchSection(section) {
        activeSection = section === 'shared' ? 'shared' : 'my';
        document.getElementById('section-my-notes').classList.toggle('d-none', activeSection !== 'my');
        document.getElementById('section-shared-notes').classList.toggle('d-none', activeSection !== 'shared');
        document.getElementById('btn-new-note').classList.toggle('d-none', activeSection !== 'my');

        document.getElementById('tab-my-notes').classList.toggle('active', activeSection === 'my');
        document.getElementById('tab-shared-notes').classList.toggle('active', activeSection === 'shared');
        applyFilters();
    }

    async function markNotificationsRead() {
        try {
            await fetch('/notifications/read-all', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            const banner = document.getElementById('share-notifications-banner');
            if (banner) banner.remove();
        } catch (err) {
            console.error(err);
        }
    }

    // Lắng nghe WebSocket thời gian thực cho ghi chú đang mở
    function subscribeToNoteChannel(noteId) {
        leaveNoteChannel();
        if (!noteId || !window.Echo) return;

        subscribedNoteChannel = `notes.${noteId}`;
        window.Echo.private(subscribedNoteChannel)
            .listen('.note.updated', (payload) => {
                const currentId = document.getElementById('note-id').value;
                if (String(currentId) !== String(payload.id)) return;

                if (payload.title !== null) {
                    document.getElementById('note-title').value = payload.title;
                }
                if (payload.content !== null) {
                    document.getElementById('note-content').value = payload.content;
                }

                const editorName = payload.editor?.name || 'Collaborator';
                setStatus(`<span class="text-success fw-semibold">Updated live by ${editorName}</span>`);
            });

        const indicator = document.getElementById('realtime-indicator');
        if (indicator) indicator.classList.remove('d-none');
    }

    function leaveNoteChannel() {
        if (subscribedNoteChannel && window.Echo) {
            window.Echo.leave(subscribedNoteChannel);
        }
        subscribedNoteChannel = null;
        const indicator = document.getElementById('realtime-indicator');
        if (indicator) indicator.classList.add('d-none');
    }

    function renderModalImages(images, canDelete = true) {
        currentModalImages = Array.isArray(images) ? images : [];
        const container = document.getElementById('note-images-preview');
        container.innerHTML = '';

        currentModalImages.forEach(img => {
            const wrapper = document.createElement('div');
            wrapper.className = 'position-relative d-inline-block';
            wrapper.innerHTML = `
                <img src="${img.url}" alt="${img.original_name || 'Attachment'}"
                     class="rounded border" style="width: 84px; height: 84px; object-fit: cover;">
                ${canDelete ? `<button type="button"
                        class="btn btn-danger btn-sm position-absolute top-0 end-0 py-0 px-1 rounded-circle"
                        style="transform: translate(30%, -30%); font-size: 0.75rem;"
                        title="Remove image"
                        onclick="removeAttachedImage(${img.id})">&times;</button>` : ''}
            `;
            container.appendChild(wrapper);
        });
    }

    async function removeAttachedImage(imageId) {
        const noteId = document.getElementById('note-id').value;
        if (!noteId || !imageId || currentPermission !== 'owner') return;

        setStatus('Removing image...');
        try {
            const res = await fetch(`/notes/${noteId}/images/${imageId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            if (!res.ok) throw new Error('Failed to delete image');

            renderModalImages(currentModalImages.filter(img => img.id !== imageId), true);
            setStatus('Saved');
        } catch (err) {
            console.error(err);
            setStatus('Image delete failed');
        }
    }

    function openNoteModal(id = '', title = '', content = '', labelIds = [], images = [], permission = 'owner', ownerName = '') {
        currentPermission = permission || 'owner';
        const isOwner = currentPermission === 'owner';
        const canEdit = currentPermission === 'owner' || currentPermission === 'edit';

        document.getElementById('note-id').value = id;
        document.getElementById('note-title').value = title;
        document.getElementById('note-content').value = content;
        document.getElementById('note-images-input').value = '';

        document.getElementById('note-title').readOnly = !canEdit;
        document.getElementById('note-content').readOnly = !canEdit;

        // Ẩn vùng nhãn & nút tải ảnh đối với người được chia sẻ (chỉ chủ sở hữu mới quản lý nhãn/ảnh gốc)
        document.getElementById('modal-labels-section').classList.toggle('d-none', !isOwner);
        document.getElementById('modal-image-upload-controls').classList.toggle('d-none', !isOwner);

        const collabBanner = document.getElementById('collab-banner');
        const collabInfo = document.getElementById('collab-info');
        if (!isOwner) {
            collabBanner.classList.remove('d-none');
            collabBanner.classList.add('d-flex');
            collabInfo.textContent = currentPermission === 'edit'
                ? `Shared by ${ownerName} • Edit access (Real-time sync enabled)`
                : `Shared by ${ownerName} • Read-only access`;
        } else if (id) {
            collabBanner.classList.remove('d-none');
            collabBanner.classList.add('d-flex');
            collabInfo.textContent = 'Owner • Real-time sync active';
        } else {
            collabBanner.classList.add('d-none');
            collabBanner.classList.remove('d-flex');
        }

        const normalizedLabelIds = (labelIds || []).map(v => String(v));
        document.querySelectorAll('.note-label-checkbox').forEach(cb => {
            cb.checked = normalizedLabelIds.includes(String(cb.value));
        });

        renderModalImages(images, isOwner);
        setStatus(canEdit ? 'Saved automatically' : 'Read-only mode');

        if (id) {
            subscribeToNoteChannel(id);
        } else {
            leaveNoteChannel();
        }

        const modalEl = document.getElementById('noteModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function scheduleAutoSave() {
        if (currentPermission === 'read') return;
        setStatus('Saving...');
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(saveNoteNow, 450);
    }

    function saveNoteNow() {
        if (currentPermission === 'read') return Promise.resolve();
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
        if (currentPermission === 'read') return;

        const idInput = document.getElementById('note-id');
        const title = document.getElementById('note-title').value;
        const content = document.getElementById('note-content').value;
        const imagesInput = document.getElementById('note-images-input');
        const isOwner = currentPermission === 'owner';
        const selectedLabels = isOwner
            ? Array.from(document.querySelectorAll('.note-label-checkbox:checked')).map(cb => cb.value)
            : [];

        const hasFiles = isOwner && imagesInput.files && imagesInput.files.length > 0;

        if (!idInput.value && title.trim() === '' && content.trim() === '' && !hasFiles && selectedLabels.length === 0) {
            setStatus('Ready');
            return;
        }

        const isUpdate = Boolean(idInput.value);
        const url = isUpdate ? `/notes/${idInput.value}` : `/notes`;

        const formData = new FormData();
        if (isUpdate) {
            formData.append('_method', 'PUT');
        }
        formData.append('title', title);
        formData.append('content', content);

        if (isOwner) {
            formData.append('sync_labels', '1');
            selectedLabels.forEach(labelId => formData.append('label_ids[]', labelId));
            if (hasFiles) {
                Array.from(imagesInput.files).forEach(file => {
                    formData.append('images[]', file);
                });
                imagesInput.value = '';
            }
        }

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });

            if (!res.ok) throw new Error('Request failed');
            const data = await res.json();

            if (data.note && data.note.id && !idInput.value) {
                idInput.value = data.note.id;
                subscribeToNoteChannel(data.note.id);
            }
            if (isOwner && data.note && Array.isArray(data.note.images)) {
                renderModalImages(data.note.images, true);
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

    document.getElementById('note-images-input').addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            clearTimeout(autoSaveTimer);
            setStatus('Uploading images...');
            saveNoteNow();
        }
    });

    document.querySelectorAll('.note-label-checkbox').forEach(cb => {
        cb.addEventListener('change', scheduleAutoSave);
    });

    document.querySelectorAll('.note-open').forEach(el => {
        el.addEventListener('click', () => {
            const permission = el.dataset.notePermission || 'owner';
            const ownerName = el.dataset.noteOwner || '';

            if (el.dataset.noteLocked === '1') {
                promptNotePassword('unlock', el.dataset.noteId, async data => {
                    openedLockedNoteId = data.note.id;
                    try {
                        const res = await fetch(`/notes/${data.note.id}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const fullData = res.ok ? await res.json() : data;
                        const note = fullData.note || data.note;
                        const labelIds = (note.labels || []).map(l => l.id);
                        openNoteModal(note.id, note.title ?? '', note.content ?? '', labelIds, note.images || [], permission, ownerName);
                    } catch (_) {
                        openNoteModal(data.note.id, data.note.title ?? '', data.note.content ?? '', [], [], permission, ownerName);
                    }
                });
                return;
            }
            const labels = JSON.parse(el.dataset.noteLabels || '[]');
            const images = JSON.parse(el.dataset.noteImages || '[]');
            openNoteModal(el.dataset.noteId, el.dataset.noteTitle, el.dataset.noteContent, labels, images, permission, ownerName);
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

    // Share Note Modal -----------------------------------------------------
    function showShareAlert(type, msg) {
        const errEl = document.getElementById('share-error');
        const okEl = document.getElementById('share-success');
        errEl.classList.add('d-none');
        okEl.classList.add('d-none');
        if (!msg) return;
        const target = type === 'error' ? errEl : okEl;
        target.textContent = msg;
        target.classList.remove('d-none');
    }

    document.querySelectorAll('.note-share-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const noteId = btn.dataset.noteId;
            const noteTitle = btn.dataset.noteTitle;
            document.getElementById('share-note-id').value = noteId;
            document.getElementById('shareNoteTitle').textContent = `Share "${noteTitle}"`;
            document.getElementById('share-email').value = '';
            showShareAlert('', '');

            bootstrap.Modal.getOrCreateInstance(document.getElementById('shareNoteModal')).show();
            await loadSharedUsers(noteId);
        });
    });

    async function loadSharedUsers(noteId) {
        const list = document.getElementById('shared-users-list');
        list.innerHTML = '<p class="text-muted small mb-0">Loading...</p>';

        try {
            const res = await fetch(`/notes/${noteId}/shares`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            renderSharedUsers(noteId, data.shares || []);
        } catch (err) {
            console.error(err);
            list.innerHTML = '<p class="text-danger small mb-0">Could not load shared users.</p>';
        }
    }

    function renderSharedUsers(noteId, shares) {
        const list = document.getElementById('shared-users-list');
        if (!shares.length) {
            list.innerHTML = '<p class="text-muted small mb-0">Not shared with anyone yet.</p>';
            return;
        }

        list.innerHTML = '';
        shares.forEach(share => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 p-2 border rounded';
            row.innerHTML = `
                <div class="overflow-hidden">
                    <div class="fw-semibold small text-truncate">${share.recipient_name}</div>
                    <div class="text-muted" style="font-size: 0.78rem;">${share.recipient_email}</div>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <select class="form-select form-select-sm" style="width: auto;" onchange="updateSharePermission(${noteId}, ${share.id}, this.value)">
                        <option value="read" ${share.permission === 'read' ? 'selected' : ''}>Read-only</option>
                        <option value="edit" ${share.permission === 'edit' ? 'selected' : ''}>Can Edit</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="revokeShare(${noteId}, ${share.id})">Revoke</button>
                </div>
            `;
            list.appendChild(row);
        });
    }

    document.getElementById('shareNoteForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const noteId = document.getElementById('share-note-id').value;
        const email = document.getElementById('share-email').value.trim();
        const permission = document.getElementById('share-permission').value;
        const btn = document.getElementById('share-submit-btn');

        showShareAlert('', '');
        btn.disabled = true;

        try {
            const res = await fetch(`/notes/${noteId}/shares`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ email, permission })
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'Could not share note.';
                showShareAlert('error', msg);
                return;
            }

            document.getElementById('share-email').value = '';
            showShareAlert('success', `Shared with ${data.share.recipient_email} (${data.share.permission}).`);
            await loadSharedUsers(noteId);
        } catch (err) {
            console.error(err);
            showShareAlert('error', 'Something went wrong.');
        } finally {
            btn.disabled = false;
        }
    });

    async function updateSharePermission(noteId, shareId, permission) {
        showShareAlert('', '');
        try {
            const res = await fetch(`/notes/${noteId}/shares/${shareId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ permission })
            });
            if (!res.ok) throw new Error('Update failed');
            showShareAlert('success', 'Permission updated.');
        } catch (err) {
            console.error(err);
            showShareAlert('error', 'Could not update permission.');
        }
    }

    async function revokeShare(noteId, shareId) {
        if (!confirm('Revoke access for this user?')) return;
        showShareAlert('', '');
        try {
            const res = await fetch(`/notes/${noteId}/shares/${shareId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            if (!res.ok) throw new Error('Revoke failed');
            showShareAlert('success', 'Access revoked.');
            await loadSharedUsers(noteId);
        } catch (err) {
            console.error(err);
            showShareAlert('error', 'Could not revoke access.');
        }
    }

    // Manage Labels (Create, Rename, Delete) -----------------------------
    function showLabelError(msg) {
        const el = document.getElementById('label-error');
        el.textContent = msg;
        el.classList.toggle('d-none', !msg);
    }

    document.getElementById('createLabelForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const input = document.getElementById('new-label-name');
        const name = input.value.trim();
        if (!name) return;

        showLabelError('');
        try {
            const res = await fetch('/labels', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ name })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg = Object.values(data.errors || {}).flat()[0] || 'Could not create label.';
                showLabelError(msg);
                return;
            }

            const noMsg = document.getElementById('no-labels-msg');
            if (noMsg) noMsg.remove();

            const list = document.getElementById('manage-labels-list');
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-2 label-manage-row';
            row.dataset.labelId = data.label.id;
            row.innerHTML = `
                <input type="text" class="form-control form-control-sm label-edit-input" value="${data.label.name}" maxlength="50">
                <button type="button" class="btn btn-sm btn-outline-success label-save-btn">Save</button>
                <button type="button" class="btn btn-sm btn-outline-danger label-delete-btn">Delete</button>
            `;
            list.appendChild(row);
            bindLabelRowEvents(row);
            input.value = '';
        } catch (err) {
            console.error(err);
            showLabelError('Something went wrong.');
        }
    });

    function bindLabelRowEvents(row) {
        const labelId = row.dataset.labelId;
        const input = row.querySelector('.label-edit-input');
        const saveBtn = row.querySelector('.label-save-btn');
        const deleteBtn = row.querySelector('.label-delete-btn');

        saveBtn.addEventListener('click', async () => {
            const name = input.value.trim();
            if (!name) return;
            showLabelError('');
            saveBtn.disabled = true;
            try {
                const res = await fetch(`/labels/${labelId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ name })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = Object.values(data.errors || {}).flat()[0] || 'Could not rename label.';
                    showLabelError(msg);
                    return;
                }
                saveBtn.textContent = 'Saved';
                setTimeout(() => { saveBtn.textContent = 'Save'; }, 1000);
            } catch (err) {
                console.error(err);
                showLabelError('Could not rename label.');
            } finally {
                saveBtn.disabled = false;
            }
        });

        deleteBtn.addEventListener('click', async () => {
            if (!confirm('Delete this label? Your notes will NOT be deleted.')) return;
            showLabelError('');
            deleteBtn.disabled = true;
            try {
                const res = await fetch(`/labels/${labelId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                if (!res.ok) throw new Error('Delete failed');
                row.remove();
            } catch (err) {
                console.error(err);
                showLabelError('Could not delete label.');
                deleteBtn.disabled = false;
            }
        });
    }

    document.querySelectorAll('.label-manage-row').forEach(bindLabelRowEvents);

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
        leaveNoteChannel();
        await saveNoteNow();
        await relockNote(openedLockedNoteId);
        openedLockedNoteId = null;
        window.location.href = activeSection === 'shared' ? '/notes?tab=shared' : '/notes';
    });
let searchDebounceTimer = null;
    function applyFilters() {
    const q = document.getElementById('live-search').value.toLowerCase().trim();

    document.querySelectorAll('.my-note-item').forEach(item => {
        const body = item.querySelector('.note-open');
        const title = (body?.dataset.noteTitle || '').toLowerCase();
        const content = (body?.dataset.noteContent || '').toLowerCase();
        const itemLabels = (item.dataset.labelIds || '').split(',').filter(Boolean);

        const matchesSearch = !q || title.includes(q) || content.includes(q);
        const matchesLabel = !activeLabelFilter || itemLabels.includes(String(activeLabelFilter));
        item.style.display = (matchesSearch && matchesLabel) ? '' : 'none';
    });

    document.querySelectorAll('.shared-note-item').forEach(item => {
        const body = item.querySelector('.note-open');
        const title = (body?.dataset.noteTitle || '').toLowerCase();
        const content = (body?.dataset.noteContent || '').toLowerCase();
        item.style.display = (!q || title.includes(q) || content.includes(q)) ? '' : 'none';
    });
}

    function filterByLabel(labelId) {
        activeLabelFilter = String(labelId || '');
        document.querySelectorAll('.label-filter-btn').forEach(btn => {
            const isSelected = String(btn.dataset.labelId || '') === activeLabelFilter;
            btn.classList.toggle('btn-dark', isSelected);
            btn.classList.toggle('active', isSelected);
            btn.classList.toggle('btn-outline-secondary', !isSelected);
        });
        applyFilters();
    }

    document.getElementById('live-search').addEventListener('input', () => {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(applyFilters, 300);
});

    function setView(type) {
        const mode = type === 'list' ? 'list' : 'grid';
        localStorage.setItem(VIEW_STORAGE_KEY, mode);

        const items = document.querySelectorAll('.note-item');
        items.forEach(item => {
            if (mode === 'list') {
                item.classList.add('view-list');
                item.classList.remove('col-md-4', 'col-sm-6');
            } else {
                item.classList.remove('view-list');
                item.classList.add('col-md-4', 'col-sm-6');
            }
        });

        const btnGrid = document.getElementById('btn-grid');
        const btnList = document.getElementById('btn-list');
        if (btnGrid && btnList) {
            btnGrid.classList.toggle('btn-secondary', mode === 'grid');
            btnGrid.classList.toggle('text-white', mode === 'grid');
            btnGrid.classList.toggle('btn-light', mode !== 'grid');

            btnList.classList.toggle('btn-secondary', mode === 'list');
            btnList.classList.toggle('text-white', mode === 'list');
            btnList.classList.toggle('btn-light', mode !== 'list');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedView = localStorage.getItem(VIEW_STORAGE_KEY) || 'grid';
        setView(savedView);

        const params = new URLSearchParams(window.location.search);
        if (params.get('tab') === 'shared') {
            switchSection('shared');
        }
    });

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