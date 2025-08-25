<?php

namespace App\Models;

use App\Models\Products;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class Transactions extends Model
{
    protected $fillable = [
        'invoice',
        'user_id',
        'member_id',
        'total_amount',
        'bonus_amount',
        'status',
        'payment_method',
    ];


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function membership()
    {
        return $this->belongsTo(Membership::class, 'member_id');
    }

    public function items()
    {
        return $this->hasMany(TransactionItems::class, 'transaction_id');
    }

    protected static function booted()
    {
        // Update stok ketika status Paid atau Completed
        static::saved(function ($transaction) {
            if (in_array($transaction->status, ['Paid', 'Completed'])) {
                DB::transaction(function () use ($transaction) {
                    foreach ($transaction->items as $item) {
                        $product = Products::find($item->product_id);

                        if ($product->stock < $item->quantity) {
                            throw new \Exception("Stok tidak cukup untuk {$product->name}");
                        }

                        $product->decrement('stock', $item->quantity);
                    }
                });
            }
        });

        // Kembalikan stok jika transaksi dihapus
        static::deleted(function ($transaction) {
            $transaction->load('items');

            foreach ($transaction->items as $item) {
                $product = Products::find($item->product_id);
                if ($product) {
                    $product->increment('stock', $item->quantity);
                }
            }

            if ($transaction->member_id) {
                $membership = Membership::where('member_id', $transaction->member_id)->first();
                if ($membership && $transaction->bonus_amount > 0) {
                    $membership->decrement('bonus_balance', $transaction->bonus_amount);
                }
            }
        });
    }
}
