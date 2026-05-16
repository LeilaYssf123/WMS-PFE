<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
public function update(Request $request)
{
    $user = $request->user();

    $validated = $request->validate([
        'name' => ['required', 'string', 'min:3', 'max:255'],
        'email' => ['required', 'email', 'unique:users,email,' . $user->id],
        'cin' => ['required', 'digits:8', 'unique:users,cin,' . $user->id],
        'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
    ], [
        'cin.unique' => 'Ce CIN est déjà utilisé par un autre utilisateur.',
        'cin.digits' => 'Le CIN doit contenir exactement 8 chiffres.',
        'email.unique' => 'Cet email est déjà utilisé par un autre utilisateur.',
        'avatar.image' => 'Le fichier doit être une image.',
    ]);

    if ($request->hasFile('avatar')) {
        $path = $request->file('avatar')->store('avatars', 'public');
        $validated['avatar'] = $path;
    }

    $user->update($validated);

    return response()->json([
        'message' => 'Profil mis à jour',
        'user' => $user->fresh()
    ]);
}

    public function changePassword(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', 'min:6'],
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Mot de passe actuel incorrect'
            ], 422);
        }

        $user->update([
            'password' => bcrypt($validated['password'])
        ]);

        return response()->json([
            'message' => 'Mot de passe modifié avec succès'
        ]);
    }
}