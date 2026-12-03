<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->name = $request->validated('name');
        $previousAvatarPath = null;

        if ($request->hasFile('avatar')) {
            $previousAvatarPath = $user->avatar_path;
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        if ($previousAvatarPath) {
            Storage::disk('public')->delete($previousAvatarPath);
        }

        return redirect()->to(route('profile.show', [], false))
            ->with('status', __('Profile updated successfully.'));
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $newPassword = $request->validated('password');

        $request->user()->update(['password' => $newPassword]);
        Auth::logoutOtherDevices($newPassword);

        return redirect()->to(route('profile.show', [], false))
            ->with('password_status', __('Password changed successfully.'));
    }
}
