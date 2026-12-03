<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferencesRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function edit(Request $request): View
    {
        return view('preferences.edit', [
            'user' => $request->user(),
            'themes' => User::THEMES,
            'fontSizes' => array_keys(User::FONT_SIZES),
        ]);
    }

    public function update(UpdatePreferencesRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()->to(route('preferences.edit', [], false))
            ->with('status', __('Preferences saved.'));
    }
}
