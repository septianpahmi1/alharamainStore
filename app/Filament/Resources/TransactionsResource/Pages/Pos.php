<?php

namespace App\Filament\Resources\TransactionsResource\Pages;

use App\Models\Products;
use Illuminate\Support\Str;
use App\Models\Transactions;
use App\Models\TransactionItems;
use Filament\Resources\Pages\Page;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Button;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use App\Filament\Resources\TransactionsResource;

class Pos extends Page
{
    protected static string $resource = TransactionsResource::class;

    protected static string $view = 'filament.resources.transactions-resource.pages.pos';
    public $user_id;
    public $payment_method;
    public $cart = [];

    public $total_amount = 0;
    public $bonus_amount = 0;

    protected function getFormSchema(): array
    {
        return [
            Select::make('user_id')
                ->label('Customer')
                ->relationship('user', 'name')
                ->searchable()
                ->required(),

            Select::make('product_id')
                ->label('Product')
                ->options(Products::all()->pluck('name', 'id'))
                ->searchable()
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set) {
                    $product = Products::find($state);
                    if ($product) {
                        $set('price', $product->selling_price);
                        $set('quantity', 1);
                    }
                }),

            TextInput::make('quantity')
                ->numeric()
                ->default(1),

            TextInput::make('price')
                ->numeric()
                ->prefix('Rp'),
        ];
    }

    public function addToCart($data)
    {
        $product = Products::find($data['product_id']);
        if ($product) {
            $subtotal = $data['price'] * $data['quantity'];
            $this->cart[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $data['quantity'],
                'price' => $data['price'],
                'subtotal' => $subtotal,
            ];
            $this->calculateTotal();
        }
    }

    public function calculateTotal()
    {
        $this->total_amount = collect($this->cart)->sum('subtotal');
        $this->bonus_amount = $this->total_amount * 0.07;
    }

    public function saveTransaction()
    {
        $transaction = Transactions::create([
            'user_id' => $this->user_id,
            'total_amount' => $this->total_amount,
            'bonus_amount' => $this->bonus_amount,
            'status' => 'paid',
            'payment_method' => $this->payment_method,
        ]);

        foreach ($this->cart as $item) {
            TransactionItems::create([
                'transaction_id' => $transaction->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'subtotal' => $item['subtotal'],
            ]);
        }

        Notification::make()
            ->title('Transaksi Berhasil')
            ->success()
            ->send();

        $this->reset(['cart', 'total_amount', 'bonus_amount']);
    }
}
