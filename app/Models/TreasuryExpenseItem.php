<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreasuryExpenseItem extends Model
{
    protected $fillable = [
        'treasury_expense_id',
        'created_by',
        'expense_item',
        'amount',
    ];

    public function treasuryExpense()
    {
        return $this->belongsTo(TreasuryExpense::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
