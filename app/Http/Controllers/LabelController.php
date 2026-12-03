<?php

namespace App\Http\Controllers;

use App\Models\Label;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LabelController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('labels', 'name')->where('user_id', $userId),
            ],
        ]);

        $label = $request->user()->labels()->create([
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'status' => 'success',
            'label' => $label,
        ], 201);
    }

    public function update(Request $request, Label $label): JsonResponse
    {
        abort_if($label->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('labels', 'name')
                    ->where('user_id', $request->user()->id)
                    ->ignore($label->id),
            ],
        ]);

        $label->update([
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'status' => 'success',
            'label' => $label->fresh(),
        ]);
    }

    public function destroy(Request $request, Label $label): JsonResponse
    {
        abort_if($label->user_id !== $request->user()->id, 403);

        // Xóa nhãn chỉ gỡ liên kết trong bảng label_note, không xóa các ghi chú
        $label->delete();

        return response()->json([
            'status' => 'success',
        ]);
    }
}