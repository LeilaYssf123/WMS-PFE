<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Mail\AdminApprovedMail;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    /**
     * Liste des utilisateurs
     */
    public function index()
    {
        return response()->json(
            User::select(
                'id',
                'name',
                'email',
                'cin',
                'role',
                'status',
                'avatar',
                'last_login_at',
                'is_online',
                'approved_by',
                'approved_at',
                'created_at'
            )
            ->latest()
            ->get()
        );
    }

    /**
     * Liste des admins en attente
     */
    public function pendingAdmins()
    {
        return response()->json(
            User::select(
                'id',
                'name',
                'email',
                'cin',
                'role',
                'status',
                'avatar',
                'created_at'
            )
            ->where('role', 'ADMIN')
            ->where('status', 'pending')
            ->latest()
            ->get()
        );
    }

    /**
     * Approuver un admin
     */
    public function approveAdmin(Request $request, User $user)
    {
        $authUser = $request->user();

        if (!$authUser || $authUser->role !== 'SUPERADMIN') {
            return response()->json([
                'message' => 'Only Super Admin can approve admin accounts.'
            ], 403);
        }

        if ($user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'This user is not an admin request.'
            ], 422);
        }

        if ($user->status === 'active') {
            return response()->json([
                'message' => 'This admin is already approved.',
                'user' => $user
            ], 200);
        }

        $user->status = 'active';
        $user->approved_by = $authUser->id;
        $user->approved_at = now();
        $user->save();

        Mail::mailer('real')
            ->to($user->email)
            ->send(new AdminApprovedMail($user));

        return response()->json([
            'message' => 'Admin approved successfully.',
            'user' => $user
        ]);
    }

    /**
     * Refuser un admin
     */
    public function rejectAdmin(Request $request, User $user)
    {
        $authUser = $request->user();

        if (!$authUser || $authUser->role !== 'SUPERADMIN') {
            return response()->json([
                'message' => 'Only Super Admin can reject admin accounts.'
            ], 403);
        }

        if ($user->role !== 'ADMIN') {
            return response()->json([
                'message' => 'This user is not an admin request.'
            ], 422);
        }

        $user->status = 'rejected';
        $user->approved_by = $authUser->id;
        $user->approved_at = now();
        $user->save();

        return response()->json([
            'message' => 'Admin request rejected.',
            'user' => $user
        ]);
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'cin' => 'required|string|max:50|unique:users,cin',
        'password' => 'required|min:6',
        'role' => 'required|string|in:SUPERADMIN,ADMIN,USER,WAREHOUSE_MANAGER,INVENTORY_MANAGER,RECEPTION_MANAGER,STOCK_MANAGER,AUDITOR',
        'avatar' => 'nullable|image|max:2048'
    ]);

    if ($request->hasFile('avatar')) {
        $path = $request->file('avatar')->store('avatars', 'public');
        $validated['avatar'] = $path;
    }

    $validated['password'] = Hash::make($validated['password']);
    $validated['status'] = $validated['role'] === 'ADMIN' ? 'pending' : 'active';
    $validated['approved_by'] = null;
    $validated['approved_at'] = null;
    $validated['is_online'] = false;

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
            'cin' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'cin')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
           'role' => ['sometimes', 'required', 'string', 'in:SUPERADMIN,ADMIN,USER,WAREHOUSE_MANAGER,INVENTORY_MANAGER,RECEPTION_MANAGER,STOCK_MANAGER,AUDITOR'],
            'status' => ['sometimes', 'required', 'string', 'in:pending,active,rejected,blocked'],
            'avatar' => ['nullable', 'image', 'max:2048']
        ]);

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = $path;
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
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

    /**
     * Bloquer un utilisateur
     */
    public function block(Request $request, User $user)
    {
        $authUser = $request->user();

        if (!$authUser || $authUser->role !== 'SUPERADMIN') {
            return response()->json([
                'message' => 'Only Super Admin can block users.'
            ], 403);
        }

        if ($authUser->id === $user->id) {
            return response()->json([
                'message' => 'You cannot block your own account.'
            ], 422);
        }

        $user->status = 'blocked';
        $user->is_online = false;
        $user->save();

        return response()->json([
            'message' => 'User blocked successfully.',
            'user' => $user
        ]);
    }

    /**
     * Débloquer un utilisateur
     */
    public function unblock(Request $request, User $user)
    {
        $authUser = $request->user();

        if (!$authUser || $authUser->role !== 'SUPERADMIN') {
            return response()->json([
                'message' => 'Only Super Admin can unblock users.'
            ], 403);
        }

        $user->status = 'active';
        $user->save();

        return response()->json([
            'message' => 'User unblocked successfully.',
            'user' => $user
        ]);
    }

    public function trashed()
{
    return response()->json(
        User::onlyTrashed()
            ->select(
                'id',
                'name',
                'email',
                'cin',
                'role',
                'status',
                'avatar',
                'deleted_at'
            )
            ->latest('deleted_at')
            ->get()
    );
}

public function restore($id)
{
    $user = User::onlyTrashed()->findOrFail($id);
    $user->restore();

    return response()->json([
        'message' => 'User restored successfully',
        'user' => $user
    ]);
}
}