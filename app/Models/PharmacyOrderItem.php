<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyOrderItem extends Model
{
    protected $table = 'pharmacy_order_items';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'medication_id',
        'quantity',
        'unit_price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'float',
    ];

    public function order()
    {
        return $this->belongsTo(PharmacyOrder::class, 'order_id');
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class, 'medication_id');
    }

    public function lineTotal(): float
    {
        return round($this->quantity * $this->unit_price, 2);
    }
}