<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Letter extends Model
{
    protected $fillable = [
        'status',
        'inventory_id',
        'inventory_item_id',

        'chassis_image',
        'engine_image',
        'color',

        'customer_name',
        'national_id',
        'phone',
        'address',

        'cash',
        'limit',
        'admin_fees',
        'paid',
        'remaining',

        'chassis_number',
        'engine_number',
    ];

    protected $casts = [
        'cash' => 'decimal:2',
        'limit' => 'decimal:2',
        'admin_fees' => 'decimal:2',
        'paid' => 'decimal:2',
        'remaining' => 'decimal:2',
    ];

    public function inventory()
    {
        return $this->belongsTo(Inventory::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
