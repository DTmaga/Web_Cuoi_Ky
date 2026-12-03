<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', Rule::in(User::THEMES)],
            'font_size' => ['required', Rule::in(array_keys(User::FONT_SIZES))],
            'default_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
