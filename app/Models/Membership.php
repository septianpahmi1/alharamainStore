<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $fillable = [
        'member_id',
        'name',
        'phone',
        'address',
        'join_date',
        'expired_at',
        'status',
        'bonus_balance',
    ];
}
