<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

class Products extends Model
{
    protected $fillable = [
        'category_id',
        'item_code',
        'barcode',
        'image',
        'name',
        'slug',
        'description',
        'cost',
        'merk',
        'stock',
        'selling_price',
        'is_active',
        'piece',
    ];


    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        $this->attributes['slug'] = Str::slug($value);
    }

    public function category()
    {
        return $this->belongsTo(Categories::class, 'category_id');
    }
}
