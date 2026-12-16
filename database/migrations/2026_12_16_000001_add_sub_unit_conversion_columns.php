<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('units')) {
            Schema::table('units', function (Blueprint $table) {
                if (! Schema::hasColumn('units', 'short_name')) {
                    $table->string('short_name', 20)->nullable()->after('name');
                }
                if (! Schema::hasColumn('units', 'base_unit_id')) {
                    $table->unsignedBigInteger('base_unit_id')->nullable()->after('short_name')->index();
                }
                if (! Schema::hasColumn('units', 'conversion_factor')) {
                    $table->decimal('conversion_factor', 14, 4)->default(1)->after('base_unit_id');
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'sub_unit_label')) {
                    $table->string('sub_unit_label', 50)->nullable()->after('unit_label');
                }
                if (! Schema::hasColumn('products', 'sub_unit_conversion')) {
                    $table->decimal('sub_unit_conversion', 14, 4)->nullable()->after('sub_unit_label');
                }
            });
        }

        if (Schema::hasTable('recipe_items')) {
            Schema::table('recipe_items', function (Blueprint $table) {
                if (! Schema::hasColumn('recipe_items', 'input_quantity')) {
                    $table->decimal('input_quantity', 14, 3)->nullable()->after('quantity');
                }
                if (! Schema::hasColumn('recipe_items', 'unit_label')) {
                    $table->string('unit_label', 50)->nullable()->after('input_quantity');
                }
            });
        }

        if (Schema::hasTable('units')) {
            $ensureUnit = function (string $name, string $shortName, ?int $baseUnitId = null, float $factor = 1.0): int {
                $existing = DB::table('units')
                    ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])
                    ->orWhereRaw('LOWER(TRIM(COALESCE(short_name, ""))) = ?', [strtolower($shortName)])
                    ->first();

                if ($existing) {
                    $updates = [];
                    if (empty($existing->short_name)) {
                        $updates['short_name'] = $shortName;
                    }
                    if ($baseUnitId && empty($existing->base_unit_id)) {
                        $updates['base_unit_id'] = $baseUnitId;
                        $updates['conversion_factor'] = $factor;
                    }
                    if (! empty($updates)) {
                        $updates['updated_at'] = now();
                        DB::table('units')->where('id', $existing->id)->update($updates);
                    }

                    return (int) $existing->id;
                }

                return (int) DB::table('units')->insertGetId([
                    'name'              => $name,
                    'short_name'        => $shortName,
                    'base_unit_id'      => $baseUnitId,
                    'conversion_factor' => $factor,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            };

            $gmId = $ensureUnit('Gram', 'gm');
            $mlId = $ensureUnit('Milliliter', 'ml');
            $pcsId = $ensureUnit('Piece', 'pcs');
            $ensureUnit('Plate', 'plate');

            $ensureUnit('Kilogram', 'kg', $gmId, 1000);
            $ensureUnit('Liter', 'L', $mlId, 1000);
            $ensureUnit('Dozen', 'dz', $pcsId, 12);
            $ensureUnit('Pack', 'pack', $pcsId, 1);
            $ensureUnit('Carton', 'ctn', $pcsId, 1);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recipe_items')) {
            Schema::table('recipe_items', function (Blueprint $table) {
                if (Schema::hasColumn('recipe_items', 'unit_label')) {
                    $table->dropColumn('unit_label');
                }
                if (Schema::hasColumn('recipe_items', 'input_quantity')) {
                    $table->dropColumn('input_quantity');
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (Schema::hasColumn('products', 'sub_unit_conversion')) {
                    $table->dropColumn('sub_unit_conversion');
                }
                if (Schema::hasColumn('products', 'sub_unit_label')) {
                    $table->dropColumn('sub_unit_label');
                }
            });
        }

        if (Schema::hasTable('units')) {
            Schema::table('units', function (Blueprint $table) {
                if (Schema::hasColumn('units', 'conversion_factor')) {
                    $table->dropColumn('conversion_factor');
                }
                if (Schema::hasColumn('units', 'base_unit_id')) {
                    $table->dropColumn('base_unit_id');
                }
                if (Schema::hasColumn('units', 'short_name')) {
                    $table->dropColumn('short_name');
                }
            });
        }
    }
};
