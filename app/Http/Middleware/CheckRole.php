<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Codelab 3: membatasi akses berdasarkan role.
// Pemakaian di route: ->middleware('role:admin') atau ->middleware('role:admin,user')
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Harus dijalankan SETELAH auth:api, supaya user sudah dikenali
        $user = auth('api')->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
