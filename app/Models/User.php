<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name','email','password','role','avatar','phone','address','is_banned'];
    protected $hidden   = ['password','remember_token'];
    protected $casts    = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_banned'         => 'boolean',
    ];

    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isSeller(): bool  { return $this->role === 'seller'; }
    public function isCustomer(): bool{ return $this->role === 'customer'; }

    public function products()     { return $this->hasMany(Product::class); }
    public function orders()       { return $this->hasMany(Order::class); }
    public function cart()         { return $this->hasOne(Cart::class); }
    public function wishlists()    { return $this->hasMany(Wishlist::class); }
    public function appNotifications() { return $this->hasMany(Notification::class); }
    public function reviews()      { return $this->hasMany(Review::class); }

    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) return null;
        return str_starts_with($this->avatar, 'http')
            ? $this->avatar
            : asset('storage/'.$this->avatar);
    }
}
