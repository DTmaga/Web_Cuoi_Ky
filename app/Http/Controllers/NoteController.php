<?php

namespace App\Http\Controllers;

use App\Events\NoteUpdated;
use App\Models\Note;
use App\Models\NoteImage;
use App\Models\SharedNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $selectedLabelId = $request->query('label');

        $notesQuery = $user->notes()
            ->with(['labels', 'images', 'shares'])
            ->orderBy('pinned_at', 'desc')
            ->orderBy('updated_at', 'desc');

        if ($selectedLabelId) {
            $notesQuery->whereHas('labels', function ($query) use ($selectedLabelId) {
                $query->where('labels.id', $selectedLabelId);
            });
        }

        $notes = $notesQuery->get();
        $labels = $user->labels()->orderBy('name')->get();

        // Danh sách ghi chú được người khác chia sẻ cho user hiện tại ("Shared With Me")
        $sharedNotes = SharedNote::where(function ($q) use ($user) {
            $q->where('recipient_id', $user->id)
                ->orWhere('recipient_email', $user->email);
        })
            ->with(['note.labels', 'note.images', 'owner:id,name,email'])
            ->orderByDesc('shared_at')
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (SharedNote $share) => $share->note !== null)
            ->values();

        $unreadNotifications = $user->unreadNotifications()->take(5)->get();

        return view('notes.index', compact(
            'notes',
            'labels',
            'selectedLabelId',
            'sharedNotes',
            'unreadNotifications'
        ));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $note = Note::accessibleBy($user)
            ->with(['labels', 'images', 'user:id,name,email'])
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'permission' => $note->permissionFor($user),
            'note' => $note,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'label_ids' => 'nullable|array',
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('user_id', $user->id),
            ],
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $note = $user->notes()->create([
            'title' => $request->input('title') ?? '',
            'content' => $request->input('content') ?? '',
            'is_pinned' => false,
        ]);

        if ($request->has('label_ids')) {
            $note->labels()->sync($request->input('label_ids', []));
        }

        $this->storeUploadedImages($request, $note);

        return response()->json([
            'status' => 'success',
            'note' => $note->load(['labels', 'images']),
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $note = Note::accessibleBy($user)->findOrFail($id);

        abort_unless($note->canEditBy($user), 403, __('You only have read-only access to this shared note.'));

        $isOwner = $note->user_id === $user->id;

        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'is_pinned' => 'nullable|boolean',
            'label_ids' => 'nullable|array',
            'label_ids.*' => [
                'integer',
                Rule::exists('labels', 'id')->where('user_id', $user->id),
            ],
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $data = [
            'title' => $request->input('title') ?? $note->title,
            'content' => $request->has('content') ? ($request->input('content') ?? '') : $note->content,
        ];

        if ($isOwner && $request->has('is_pinned')) {
            $isPinned = (bool) $request->input('is_pinned');
            $data['is_pinned'] = $isPinned;
            $data['pinned_at'] = $isPinned ? now() : null;
        }

        $note->update($data);

        if ($isOwner && ($request->has('label_ids') || $request->boolean('sync_labels'))) {
            $note->labels()->sync($request->input('label_ids', []));
        }

        if ($isOwner) {
            $this->storeUploadedImages($request, $note);
        }

        $freshNote = $note->fresh()->load(['labels', 'images']);

        // Phát sự kiện cập nhật theo thời gian thực qua WebSocket cho các thành viên đang mở cùng ghi chú
        broadcast(new NoteUpdated($freshNote, $user))->toOthers();

        return response()->json([
            'status' => 'success',
            'note' => $freshNote,
        ]);
    }

    public function destroyImage(Request $request, string $id, string $imageId): JsonResponse
    {
        $note = $request->user()->notes()->findOrFail($id);
        $image = $note->images()->findOrFail($imageId);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $note = auth()->user()->notes()->with('images')->findOrFail($id);

        foreach ($note->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $note->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }

    private function storeUploadedImages(Request $request, $note): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        foreach ($request->file('images') as $file) {
            if (! $file->isValid()) {
                continue;
            }

            $path = $file->store('note-images', 'public');
            NoteImage::create([
                'note_id' => $note->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ]);
        }
    }
}