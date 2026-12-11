<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use App\Helpers\BranchHelper;

class SetBranchContext
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Restaurant-only mode: the session always points to the restaurant branch
            Session::put('active_branch_id', BranchHelper::fixedBranchId());

            // Keep Spatie team context on the user's own branch (or global for super admin).
            // Do not force the restaurant branch here, or branch-scoped roles stop matching.
            $teamId = !empty($user->branch_id) ? (int) $user->branch_id : null;
            if (function_exists('setPermissionsTeamId')) {
                setPermissionsTeamId($teamId);
            }

            // Share context variables with all Blade views
            View::share('current_branch_id', BranchHelper::getActiveBranchId());
            View::share('is_all_branches', false);
            View::share('current_branch', BranchHelper::getActiveBranch());
            View::share('can_switch_branch', false);
            View::share('available_branches', BranchHelper::getAvailableBranches());
            View::share('is_restaurant_branch', true);
        }

        return $next($request);
    }
}
