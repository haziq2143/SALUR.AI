<?php

namespace App\Http\Middleware;

use App\Services\DemoSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoRole
{
    public function __construct(
        private DemoSessionService $demoSession
    ) {}

    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $activeRole = $this->demoSession->activeRole($request);
        if (! in_array($activeRole, $allowedRoles, true)) {
            $message = 'Akses ditolak: peran aktif (' . $activeRole . ') tidak memiliki izin untuk aksi ini.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['error' => $message, 'active_role' => $activeRole], 403);
            }
            abort(403, $message);
        }

        return $next($request);
    }
}
