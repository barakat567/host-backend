<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceZone extends Model
{
    protected $fillable = ['name', 'region'];

    public function employees()
    {
        return $this->hasMany(Employee::class, 'zone_id');
    }
}
