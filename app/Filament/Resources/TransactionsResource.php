<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Products;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Transactions;
use Filament\Resources\Resource;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Wizard\Step;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\TransactionsResource\Pages;
use App\Filament\Resources\TransactionsResource\RelationManagers;

class TransactionsResource extends Resource
{
    protected static ?string $model = Transactions::class;
    protected static ?string $navigationGroup = 'Main Data';
    protected static ?string $navigationLabel = 'Transaction';
    // protected static ?string $navigationParentItem = 'Transaction';
    protected static ?string $modelLabel = 'Transaction';
    protected static ?string $pluralModelLabel = 'Transaction';
    protected static ?string $navigationIcon = 'heroicon-o-document-currency-dollar';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form

            ->schema([
                Wizard::make()->columnSpan('full')
                    ->steps([
                        Step::make('Items Detail')
                            ->description('Tambah produk ke transaksi')
                            ->schema([
                                Repeater::make('items')->label('')
                                    ->relationship('items')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('barcode')
                                                    ->label('Product Scan')
                                                    ->reactive()
                                                    ->autofocus()
                                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                        if (!$state) return;

                                                        $product = \App\Models\Products::where('barcode', $state)
                                                            ->where('is_active', 1)
                                                            ->first();

                                                        // if (!$product) {
                                                        //     Notification::make()
                                                        //         ->title('Produk tidak ditemukan')
                                                        //         ->danger()
                                                        //         ->body('Barcode tidak sesuai dengan produk aktif.')
                                                        //         ->send();
                                                        //     $set('barcode', '');
                                                        //     return;
                                                        // }

                                                        // Ambil semua item dari repeater
                                                        $items = collect($get('../../items') ?? []);

                                                        // Cek apakah produk sudah ada
                                                        $existingIndex = $items->search(fn($item) => $item['product_id'] == $product->id);

                                                        if ($existingIndex !== false) {
                                                            // Update quantity dan subtotal
                                                            $items[$existingIndex]['quantity']++;
                                                            $items[$existingIndex]['subtotal'] =
                                                                $items[$existingIndex]['quantity'] * $items[$existingIndex]['price'];

                                                            $set('../../items', $items->toArray());

                                                            Notification::make()
                                                                ->title('Quantity bertambah')
                                                                ->success()
                                                                ->body("{$product->name} bertambah menjadi {$items[$existingIndex]['quantity']} unit.")
                                                                ->send();
                                                        } else {
                                                            // Tambah produk baru
                                                            $items->push([
                                                                'barcode' => $product->barcode,
                                                                'product_id' => $product->id,
                                                                'product_name' => $product->name,
                                                                'price' => $product->selling_price,
                                                                'quantity' => 1,
                                                                'subtotal' => $product->selling_price,
                                                            ]);

                                                            $set('../../items', $items->toArray());

                                                            Notification::make()
                                                                ->title('Produk ditambahkan')
                                                                ->success()
                                                                ->body("{$product->name} berhasil ditambahkan.")
                                                                ->send();
                                                        }

                                                        // Kosongkan input untuk scan berikutnya
                                                        $set('barcode', '');
                                                    }),
                                                Hidden::make('product_id'),
                                                TextInput::make('product_name')
                                                    ->label('Product Name')
                                                    ->readonly(),
                                            ]),

                                        Grid::make(3)
                                            ->schema([
                                                Forms\Components\TextInput::make('quantity')
                                                    ->numeric()
                                                    ->reactive()
                                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                        $product = \App\Models\Products::find($get('product_id'));
                                                        if ($product && $state > $product->stock) {
                                                            $set('quantity', $product->stock); // reset ke stok maksimal
                                                            Notification::make()
                                                                ->title('Stok tidak cukup')
                                                                ->danger()
                                                                ->body("Stok {$product->name} hanya tersedia {$product->stock} unit.")
                                                                ->send();
                                                        } else {
                                                            $set('subtotal', $state * $get('price'));
                                                        }
                                                    }),

                                                Forms\Components\TextInput::make('price')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->reactive()
                                                    ->readOnly(),

                                                Forms\Components\TextInput::make('subtotal')
                                                    ->numeric()
                                                    ->prefix('Rp')
                                                    ->readOnly(),
                                            ]),
                                    ])
                                    ->createItemButtonLabel('Tambah Produk'),
                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'Pending' => 'Pending',
                                        'Paid' => 'Paid',
                                        'Shipped' => 'Shipped',
                                        'Completed' => 'Completed',
                                        'Cancelled' => 'Cancelled',
                                    ])
                                    ->native(false)
                                    ->required(),

                                Select::make('payment_method')
                                    ->label('Payment Method')
                                    ->options([
                                        'Cash' => 'Cash',
                                        'Bank Transfer' => 'Bank Transfer',
                                    ])
                                    ->native(false)
                                    ->required(),
                            ]),

                        Step::make('Transaction Detail')
                            ->description('Masukkan detail transaksi')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('member_id')
                                            ->label('Membercard Number')
                                            ->reactive()
                                            ->autofocus()
                                            ->afterStateUpdated(function ($state, callable $set) {
                                                $membership = \App\Models\Membership::where('member_id', $state)
                                                    ->where('status', 'Active')
                                                    ->first();

                                                $set('customer_name', $membership ? $membership->name : null);
                                            }),

                                        TextInput::make('customer_name')
                                            ->label('Nama Customer')
                                            ->disabled(),


                                    ]),
                            ]),

                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice')->label('No Transaksi')->searchable()->copyable()->copyMessage('Transaction code copied')
                    ->copyMessageDuration(1000),
                TextColumn::make('membership.name')
                    ->label('Customer')
                    ->searchable()
                    ->getStateUsing(fn($record) => optional($record->membership)->name ?? 'UMUM'),
                TextColumn::make('total_amount')->label('Total')->money('idr', true),
                BadgeColumn::make('status')->colors([
                    'warning' => 'Pending',
                    'success' => 'Paid',
                    'danger' => 'Cancelled',
                ]),
                TextColumn::make('payment_method')->label('Payment Method'),
                TextColumn::make('created_at')->dateTime('d M Y H:i'),
            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                Action::make('viewDetails')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Detail Transaksi')
                    ->modalContent(function ($record) {
                        return view('filament.resources.transactions-resource.pages.detail', ['transaction' => $record]);
                    })
                    ->slideOver()
                    ->modalSubmitAction(false)
                    ->color('primary'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransactions::route('/create'),
            // 'edit' => Pages\EditTransactions::route('/{record}/edit'),
        ];
    }
}
