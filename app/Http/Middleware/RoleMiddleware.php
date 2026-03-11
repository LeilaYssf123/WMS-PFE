<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Si tu as casté role en Enum, on récupère la valeur string
        $userRole = is_object($user->role) && property_exists($user->role, 'value')
            ? $user->role->value
            : $user->role;

        if (!in_array($userRole, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden (role)',
                'your_role' => $userRole,
                'allowed_roles' => $roles
            ], 403);
        }

        return $next($request);
    }
}