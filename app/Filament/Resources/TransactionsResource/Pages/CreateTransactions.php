<?php

namespace App\Filament\Resources\TransactionsResource\Pages;

use App\Filament\Resources\TransactionsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateTransactions extends CreateRecord
{
    protected static string $resource = TransactionsResource::class;
    // protected function mutateFormDataBeforeCreate(array $data): array
    // {
    //     $totalAmount = 0;
    //     $totalMargin = 0;

    //     foreach ($data['items'] as $item) {
    //         $product = \App\Models\Products::find($item['product_id']);
    //         if ($product) {
    //             $subtotal = $product->selling_price * $item['quantity'];
    //             $margin = ($product->selling_price - $product->cost) * $item['quantity'];

    //             $totalAmount += $subtotal;
    //             $totalMargin += $margin;
    //         }
    //     }

    //     $data['total_amount'] = $totalAmount;
    //     $data['bonus_amount'] = $totalMargin * 0.07;

    //     return $data;
    // }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index'); // redirect ke list page
    }
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $count = \App\Models\Transactions::count() + 1;

        $bulan = now()->format('m');
        $tahun = now()->format('y');
        $kodeKasir = 'KSR';

        $data['invoice'] = sprintf("%04d/%s/UTM/%s%s", $count, $kodeKasir, $bulan, $tahun);

        if (empty($data['user_id'])) {
            $data['user_id'] = 4;
        }
        $data['total_amount'] = 0;
        $data['bonus_amount'] = 0;

        return $data;
    }
    protected function afterCreate(): void
    {
        $totalAmount = 0;
        $totalMargin = 0;

        foreach ($this->record->items as $item) {
            $product = $item->product;
            if ($product) {
                $subtotal = $product->selling_price * $item->quantity;
                $margin = ($product->selling_price - $product->cost) * $item->quantity;

                $totalAmount += $subtotal;
                $totalMargin += $margin;
            }
        }

        $bonus = 0;
        if ($this->record->member_id) {
            $membership = \App\Models\Membership::where('member_id', $this->record->member_id)
                ->where('status', 'Active')
                ->first();

            if ($membership) {
                $bonus = $totalMargin * 0.10;
                $membership->increment('bonus_balance', $bonus);
            }
        }

        $this->record->update([
            'total_amount' => $totalAmount,
            'bonus_amount' => $bonus,
        ]);
    }
}
