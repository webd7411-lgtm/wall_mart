<?php

namespace App\Http\Middleware;

use App\Helpers\BranchHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SetBranchContext
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Single-restaurant mode: always use the fixed restaurant branch.
            Session::put('active_branch_id', BranchHelper::fixedBranchId());

            $teamId = !empty($user->branch_id) ? (int) $user->branch_id : null;
            if (function_exists('setPermissionsTeamId')) {
                setPermissionsTeamId($teamId);
            }
        }

        return $next($request);
    }
}
