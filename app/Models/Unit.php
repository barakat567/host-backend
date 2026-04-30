<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Unit extends Model
{
    protected $fillable = [
        'client_id', 'unit_number', 'floor', 'building', 'status',
        'guest_name', 'guest_mobile', 'activated_at', 'checkout_at', 'whatsapp_link',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'checkout_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function generateWhatsAppLink(string $baseUrl): string
    {
        $token = Str::random(32);
        return $baseUrl . '/guest/' . $this->id . '?token=' . $token;
    }

    public function isOccupied(): bool
    {
        return $this->status === 'occupied';
    }
}
