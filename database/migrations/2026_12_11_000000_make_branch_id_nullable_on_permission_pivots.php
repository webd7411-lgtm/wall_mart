<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Global (super admin) role assignments are stored with a null branch_id.
     *
     * The original Spatie teams migration created `branch_id` as NOT NULL and
     * part of the composite primary key, so assigning a role without a branch
     * fails with "Column 'branch_id' cannot be null".
     */
    public function up(): void
    {
        $this->makeRolesBranchIdNullable();

        $this->makeBranchIdNullable(
            'model_has_roles',
            'role_id',
            'model_has_roles_branch_role_model_unique',
            'model_has_roles_branch_id_index'
        );

        $this->makeBranchIdNullable(
            'model_has_permissions',
            'permission_id',
            'model_has_permissions_branch_perm_model_unique',
            'model_has_permissions_branch_id_index'
        );
    }

    private function makeRolesBranchIdNullable(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $columns = collect(Schema::getColumns('roles'))->keyBy('name');

        if ($columns->has('branch_id') && ! $columns->get('branch_id')['nullable']) {
            DB::statement('ALTER TABLE `roles` MODIFY `branch_id` BIGINT UNSIGNED NULL');
        }
    }

    private function makeBranchIdNullable(string $table, string $pivotColumn, string $uniqueName, string $branchIndex): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = collect(Schema::getColumns($table))->keyBy('name');

        if (! $columns->has('branch_id') || $columns->get('branch_id')['nullable']) {
            return;
        }

        $indexes = collect(Schema::getIndexes($table));
        $indexNames = $indexes->pluck('name');
        $primary = $indexes->firstWhere('primary', true);

        // `branch_id` is implicitly NOT NULL while it is part of the primary
        // key, so move the primary key to a dedicated auto-increment `id`.
        if ($primary && $primary['columns'] !== ['id']) {
            DB::statement("ALTER TABLE `{$table}` DROP PRIMARY KEY");
        }

        if (! $columns->has('id')) {
            DB::statement("ALTER TABLE `{$table}` ADD `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
        } elseif ($primary && $primary['columns'] !== ['id']) {
            DB::statement("ALTER TABLE `{$table}` ADD PRIMARY KEY (`id`)");
        }

        DB::statement("ALTER TABLE `{$table}` MODIFY `branch_id` BIGINT UNSIGNED NULL");

        if (! $indexNames->contains($uniqueName)) {
            DB::statement("ALTER TABLE `{$table}` ADD UNIQUE KEY `{$uniqueName}` (`branch_id`, `{$pivotColumn}`, `model_id`, `model_type`)");
        }

        if (! $indexNames->contains($branchIndex)) {
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$branchIndex}` (`branch_id`)");
        }
    }

    public function down(): void
    {
        // Global role assignments depend on branch_id being nullable.
    }
};
