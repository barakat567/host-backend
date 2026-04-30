<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = [
        'user_id', 'facility_name', 'region', 'city', 'district',
        'address', 'units_count', 'services', 'whatsapp_number',
    ];

    protected $casts = [
        'services' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function units()
    {
        return $this->hasMany(Unit::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
