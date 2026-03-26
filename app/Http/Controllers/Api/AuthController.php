<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{

    /**
     * LOGIN USER
     */
    public function login(Request $request)
{

    $request->validate([
        'email' => 'required|email',
        'password' => 'required'
    ]);

    $credentials = $request->only('email', 'password');

    if (!Auth::attempt($credentials)) {

        return response()->json([
            'message' => 'Invalid credentials'
        ], 401);

    }

    $user = Auth::user();

    // 🔴 mettre tous les utilisateurs offline
    User::query()->update(['is_online' => false]);

    // 🟢 connecter l'utilisateur actuel
    $user->last_login_at = now();
    $user->is_online = true;
    $user->save();

    $token = $user->createToken('wms_token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user
    ]);

}

    public function logout(Request $request)
{
    $user = $request->user();

    if ($user) {

        // passer offline
        $user->is_online = false;
        $user->save();

        // supprimer tous les tokens
        $user->tokens()->delete();

    }

    return response()->json([
        'message' => 'Logged out successfully'
    ]);
}


    /**
     * REGISTER USER
     */
    public function register(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'avatar' => 'nullable|image|max:2048'
        ]);

        // upload avatar
        if ($request->hasFile('avatar')) {

            $path = $request->file('avatar')->store('avatars', 'public');

            $data['avatar'] = $path;

        }

        // hash password
        $data['password'] = Hash::make($data['password']);

        // default role
        $data['role'] = 'USER';

        $user = User::create($data);

        $token = $user->createToken('wms_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user
        ]);

    }


    /**
     * CHECK EMAIL EXIST
     */
    public function checkEmail(Request $request)
    {

        $request->validate([
            'email' => 'required|email'
        ]);

        $exists = User::where('email', $request->email)->exists();

        return response()->json([
            'exists' => $exists
        ]);

    }

}