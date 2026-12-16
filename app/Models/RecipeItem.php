<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecipeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_recipe_id',
        'raw_material_id',
        'quantity',
        'input_quantity',
        'unit_label',
    ];

    protected $casts = [
        'product_recipe_id' => 'integer',
        'raw_material_id' => 'integer',
        'quantity' => 'float',
        'input_quantity' => 'float',
    ];

    public function recipe()
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(Product::class, 'raw_material_id');
    }
}
