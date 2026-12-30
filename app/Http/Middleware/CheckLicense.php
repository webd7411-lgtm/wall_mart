<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;

class CheckLicense
{
    public function __construct(private LicenseService $license)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $routeName = (string) optional($request->route())->getName();

        if (in_array($routeName, (array) config('license.bypass_routes', []), true)) {
            return $next($request);
        }

        if (! $this->license->isLocked()) {
            $this->license->shareBanner();

            return $next($request);
        }

        $data = $this->license->lockData();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'license_locked',
                'state' => $data['state'],
                'message' => $data['message'],
            ], 423);
        }

        return response()->view('license.locked', $data, 423);
    }
}
