<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    public $timestamps  = false;
    protected $fillable = ['product_id','image_url','is_primary','sort_order'];
    protected $casts    = ['is_primary' => 'boolean'];

    public function product() { return $this->belongsTo(Product::class); }

    public function getImageUrlAttribute($value): string
    {
        return str_starts_with($value, 'http') ? $value : asset('storage/'.$value);
    }
}
