<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name','slug','description','image','is_active'];
    protected $casts    = ['is_active' => 'boolean'];

    public function products() { return $this->hasMany(Product::class); }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($c) {
            if (empty($c->slug)) $c->slug = Str::slug($c->name);
        });
    }
}
