<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'user_id', 'company_name', 'commercial_registration', 'service_types',
    ];

    protected $casts = [
        'service_types' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
