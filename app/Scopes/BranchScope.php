<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use App\Helpers\BranchHelper;

class BranchScope implements Scope
{
    /**
     * Single-store mode: global branch query filtering is disabled so all
     * records belong to the single restaurant without multi-branch scoping.
     */
    public function apply(Builder $builder, Model $model)
    {
        // No-op: multi-branch scoping disabled.
    }
}
