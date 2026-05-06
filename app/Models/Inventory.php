<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
protected $fillable = ['warehouse_id', 'product_id'];

public function warehouse()
{
    return $this->belongsTo(Warehouse::class);
}

public function product()
{
    return $this->belongsTo(Product::class);
}

public function items()
{
    return $this->hasMany(InventoryItem::class);
}
}
