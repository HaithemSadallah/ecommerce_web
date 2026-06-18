<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'user_id','order_number','subtotal','tax','shipping','total_price',
        'status','payment_status','payment_method','payment_id','shipping_address','notes',
    ];
    protected $casts = [
        'subtotal'         => 'decimal:2',
        'tax'              => 'decimal:2',
        'shipping'         => 'decimal:2',
        'total_price'      => 'decimal:2',
        'shipping_address' => 'array',
    ];

    public function user()    { return $this->belongsTo(User::class); }
    public function items()   { return $this->hasMany(OrderItem::class); }
    public function reviews() { return $this->hasMany(Review::class); }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($o) {
            if (empty($o->order_number))
                $o->order_number = 'ORD-'.strtoupper(Str::random(8));
        });
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending','processing']);
    }
}
