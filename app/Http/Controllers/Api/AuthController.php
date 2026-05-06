<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Mail\AdminApprovalRequestedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    /**
     * LOGIN USER
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'captcha_token' => 'required|string'
        ]);

        if (!$this->verifyCaptcha($request->captcha_token)) {
            return response()->json([
                'message' => 'Captcha validation failed.'
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        if ($user->role === 'ADMIN' && $user->status === 'pending') {
            return response()->json([
                'message' => 'Your admin account is still waiting for Super Admin approval.'
            ], 403);
        }

        if ($user->role === 'ADMIN' && $user->status === 'rejected') {
            return response()->json([
                'message' => 'Your admin account request was rejected.'
            ], 403);
        }

        if ($user->status === 'blocked') {
            return response()->json([
                'message' => 'Your account is blocked.'
            ], 403);
        }

        $user->is_online = true;
        $user->last_login_at = now();
        $user->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user
        ]);
    }

    /**
     * LOGOUT USER
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            $user->is_online = false;
            $user->save();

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
        'cin' => 'required|string|max:50|unique:users,cin',
        'password' => 'required|min:6',
        'role' => 'required|in:SUPERADMIN,ADMIN,USER,WAREHOUSE_MANAGER,INVENTORY_MANAGER,RECEPTION_MANAGER,STOCK_MANAGER,AUDITOR',
        'captcha_token' => 'required|string',
        'avatar' => 'nullable|image|max:2048'
    ]);

    if (!$this->verifyCaptcha($request->captcha_token)) {
        return response()->json([
            'message' => 'Captcha validation failed.'
        ], 422);
    }

    unset($data['captcha_token']);

    if ($request->hasFile('avatar')) {
        $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
    }

    $data['password'] = bcrypt($data['password']);

    // Seul ADMIN attend approbation, les autres sont actifs directement
    $data['status'] = $data['role'] === 'ADMIN' ? 'pending' : 'active';
    $data['approved_by'] = null;
    $data['approved_at'] = null;
    $data['is_online'] = false;

    $user = User::create($data);

    if ($user->role === 'ADMIN' && $user->status === 'pending') {
        $superAdminEmail = env('SUPER_ADMIN_EMAIL', 'superadmin@example.com');

        Mail::mailer('real')
            ->to($superAdminEmail)
            ->send(new AdminApprovalRequestedMail($user));

        return response()->json([
            'message' => 'Your admin request has been submitted and is waiting for Super Admin approval.',
            'user' => $user
        ], 201);
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'token' => $token,
        'user' => $user
    ], 201);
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

    /**
 * CHECK CIN EXIST
 */
public function checkCin(Request $request)
{
    $request->validate([
        'cin' => 'required|string'
    ]);

    $exists = User::where('cin', $request->cin)->exists();

    return response()->json([
        'exists' => $exists
    ]);
}

    /**
     * VERIFY RECAPTCHA
     * Local only: verify=false to avoid SSL issue on Laragon/Windows
     */
    private function verifyCaptcha(?string $token): bool
    {
        if (!$token) {
            return false;
        }

        $response = Http::withOptions([
            'verify' => false
        ])->asForm()->post(
            'https://www.google.com/recaptcha/api/siteverify',
            [
                'secret' => env('RECAPTCHA_SECRET_KEY'),
                'response' => $token,
            ]
        );

        return $response->json('success') === true;
    }
}