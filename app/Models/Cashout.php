<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cashout extends Model
{
    protected $fillable = [
        'member_id',
        'amount'
    ];

    public function member()
    {
        return $this->belongsTo(Membership::class, 'member_id');
    }
}
