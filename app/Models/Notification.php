<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    public $timestamps  = false;
    protected $fillable = ['user_id','type','title','message','data','is_read','read_at'];
    protected $casts    = ['is_read' => 'boolean', 'data' => 'array', 'read_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function markAsRead(): void { $this->update(['is_read' => true, 'read_at' => now()]); }
}
