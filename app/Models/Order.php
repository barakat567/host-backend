<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'client_id', 'unit_id', 'employee_id', 'type', 'status',
        'description', 'notes', 'total_amount', 'guest_name', 'guest_mobile',
        'assigned_at', 'completed_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function recalculateTotal(): void
    {
        $this->total_amount = $this->items()->sum('total_price');
        $this->save();
    }
}
