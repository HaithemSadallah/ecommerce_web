<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    public $timestamps  = false;
    protected $fillable = ['cart_id','product_id','quantity'];
    protected $casts    = ['quantity' => 'integer'];

    public function cart()    { return $this->belongsTo(Cart::class); }
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }

    public function getSubtotalAttribute(): float
    {
        return $this->product->price * $this->quantity;
    }
}
