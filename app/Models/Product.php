<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id','category_id','name','slug','description',
        'price','stock','rating','rating_count','status','is_featured',
    ];
    protected $casts = [
        'price'       => 'decimal:2',
        'rating'      => 'decimal:2',
        'is_featured' => 'boolean',
    ];

    public function user()      { return $this->belongsTo(User::class); }
    public function category()  { return $this->belongsTo(Category::class); }
    public function images()    { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
    public function cartItems() { return $this->hasMany(CartItem::class); }
    public function orderItems(){ return $this->hasMany(OrderItem::class); }
    public function wishlists() { return $this->hasMany(Wishlist::class); }
    public function reviews()   { return $this->hasMany(Review::class); }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($p) {
            if (empty($p->slug)) $p->slug = Str::slug($p->name).'-'.Str::random(6);
        });
    }

    public function isInStock(): bool  { return $this->stock > 0; }
    public function isApproved(): bool { return $this->status === 'approved'; }

    public function updateRating(): void
    {
        $avg   = $this->reviews()->where('is_approved', true)->avg('rating') ?? 0;
        $count = $this->reviews()->where('is_approved', true)->count();
        $this->update(['rating' => round($avg, 2), 'rating_count' => $count]);
    }
}
