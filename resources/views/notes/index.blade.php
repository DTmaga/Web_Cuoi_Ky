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
                    <div class="card-body note-open" data-note-id="{{ $note->id }}" data-note-title="{{ $note->title }}" data-note-content="{{ $note->content }}">
                        @if($note->is_pinned)
                            <span class="badge bg-warning text-dark float-end">Pinned</span>
                        @endif
                        <h5 class="card-title fw-bold">{{ $note->title ?: 'Untitled' }}</h5>
                        <p class="card-text text-muted text-truncate">{{ $note->content }}</p>
                    </div>
                    <div class="card-footer bg-transparent border-0 text-end">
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
            openNoteModal(el.dataset.noteId, el.dataset.noteTitle, el.dataset.noteContent);
        });
    });

    document.querySelectorAll('.note-delete').forEach(el => {
        el.addEventListener('click', () => confirmDelete(el.dataset.noteId));
    });

    document.getElementById('note-title').addEventListener('input', scheduleAutoSave);
    document.getElementById('note-content').addEventListener('input', scheduleAutoSave);

    document.getElementById('noteModal').addEventListener('hidden.bs.modal', async () => {
        clearTimeout(autoSaveTimer);
        await saveNoteNow();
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

    async function confirmDelete(id) {
        if (!confirm("Are you sure you want to delete this note? This action cannot be undone.")) {
            return;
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
        } catch (err) {
            alert("Could not delete note.");
        }
    }
</script>
@endsection