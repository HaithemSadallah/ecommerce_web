<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['user_id'];

    public function user()  { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(CartItem::class); }

    public function getTotalAttribute(): float
    {
        return $this->items->sum(fn($i) => $i->product->price * $i->quantity);
    }
    public function getItemCountAttribute(): int
    {
        return $this->items->sum('quantity');
    }
}
