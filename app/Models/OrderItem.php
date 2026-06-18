<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps  = false;
    protected $fillable = ['order_id','product_id','product_name','price','quantity','subtotal'];
    protected $casts    = ['price' => 'decimal:2', 'subtotal' => 'decimal:2', 'quantity' => 'integer'];

    public function order()   { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
