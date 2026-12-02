<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Note;

class NoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $notes = auth()->user()->notes()
                               ->orderBy('pinned_at', 'desc')
                               ->orderBy('updated_at', 'desc')
                               ->get();
        
        // Trả về view giao diện
        return view('notes.index', compact('notes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ]);

        $note = auth()->user()->notes()->create([
            'title' => $request->input('title') ?? '',
            'content' => $request->input('content') ?? '',
            'is_pinned' => false,
        ]);

        return response()->json([
            'status' => 'success',
            'note' => $note,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $note = auth()->user()->notes()->findOrFail($id);

        $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'is_pinned' => 'nullable|boolean',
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

        return response()->json([
            'status' => 'success',
            'note' => $note->fresh(),
        ]);
    }

    public function destroy(string $id)
    {
        $note = auth()->user()->notes()->findOrFail($id);
        $note->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }
} 