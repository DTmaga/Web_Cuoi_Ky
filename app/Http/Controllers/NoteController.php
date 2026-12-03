<?php

namespace App\Http\Controllers;

use App\Models\NoteImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $selectedLabelId = $request->query('label');

        $notesQuery = $user->notes()
            ->with(['labels', 'images'])
            ->orderBy('pinned_at', 'desc')
            ->orderBy('updated_at', 'desc');

        if ($selectedLabelId) {
            $notesQuery->whereHas('labels', function ($query) use ($selectedLabelId) {
                $query->where('labels.id', $selectedLabelId);
            });
        }

        $notes = $notesQuery->get();
        $labels = $user->labels()->orderBy('name')->get();

        return view('notes.index', compact('notes', 'labels', 'selectedLabelId'));
    }

    /**
     * Return full details (including labels & images) for a single unlocked note.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $note = $request->user()->notes()
            ->with(['labels', 'images'])
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'note' => $note,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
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
        $note = $user->notes()->findOrFail($id);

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

        if ($request->has('is_pinned')) {
            $isPinned = (bool) $request->input('is_pinned');
            $data['is_pinned'] = $isPinned;
            $data['pinned_at'] = $isPinned ? now() : null;
        }

        $note->update($data);

        if ($request->has('label_ids') || $request->boolean('sync_labels')) {
            $note->labels()->sync($request->input('label_ids', []));
        }

        $this->storeUploadedImages($request, $note);

        return response()->json([
            'status' => 'success',
            'note' => $note->fresh()->load(['labels', 'images']),
        ]);
    }

    /**
     * Delete a single attached image from a note.
     */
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