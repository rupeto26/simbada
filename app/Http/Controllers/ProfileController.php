<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => request()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $oldEmail = $user->email;
        $oldAvatarGender = $user->avatar_gender;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'confirmed'],
            'avatar_gender' => ['required', Rule::in(['male', 'female'])],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
        AuditLog::record('profile.update', 'Profil pengguna diperbarui.', $user, [
            'email_changed' => $oldEmail !== $user->email,
            'password_changed' => array_key_exists('password', $data),
            'avatar_gender_changed' => $oldAvatarGender !== $user->avatar_gender,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
