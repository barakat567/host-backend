<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'user_id', 'identity_no', 'nationality', 'department', 'zone_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function zone()
    {
        return $this->belongsTo(ServiceZone::class, 'zone_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
