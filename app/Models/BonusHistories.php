<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BonusHistories extends Model
{
    protected $fillable = [
        'user_id',
        'transaction_id',
        'bonus_amount',
        'status',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transactions::class, 'transaction_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
