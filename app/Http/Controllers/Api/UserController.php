<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Liste des utilisateurs
     */
    public function index()
    {
        return response()->json(
            User::select('id', 'name', 'email', 'role', 'avatar','last_login_at','is_online', 'created_at')
                ->latest()
                ->get()
        );
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|string|in:ADMIN,USER,SUPER_ADMIN',
            'avatar' => 'nullable|image|max:2048'
        ]);

        // upload avatar
        if ($request->hasFile('avatar')) {

            $path = $request->file('avatar')->store('avatars', 'public');

            $validated['avatar'] = $path;
        }

        // hash password
        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json([
            'message' => 'User created successfully',
            'user' => $user
        ], 201);
    }

    /**
     * Afficher un utilisateur
     */
    public function show(User $user)
    {
        return response()->json($user);
    }

    /**
     * Mettre à jour un utilisateur
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['sometimes', 'required', 'string', 'in:ADMIN,USER,SUPER_ADMIN'],
            'avatar' => ['nullable', 'image', 'max:2048']
        ]);

        if ($request->hasFile('avatar')) {

            $path = $request->file('avatar')->store('avatars', 'public');

            $validated['avatar'] = $path;
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès.',
            'user' => $user
        ]);
    }

    /**
     * Supprimer un utilisateur
     */
   public function destroy(User $user)
{
    $user->delete();

    return response()->json([
        'message' => 'User deleted successfully'
    ]);
}
}