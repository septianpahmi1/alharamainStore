<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\Membership;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\ToggleButtons;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\MembershipResource\Pages;
use App\Filament\Resources\MembershipResource\RelationManagers;

class MembershipResource extends Resource
{
    protected static ?string $model = Membership::class;

    protected static ?string $navigationGroup = 'User Management';
    protected static ?string $navigationLabel = 'Membership';
    protected static ?string $modelLabel = 'Member';
    protected static ?string $pluralModelLabel = 'Membership';
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('member_id')
                    ->label('ID Member')
                    ->numeric()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                TextInput::make('phone')
                    ->label('Phone Member')
                    ->numeric()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('address')
                    ->label('Address'),
                DatePicker::make('join_date')
                    ->label('Join Date'),
                Select::make('status')
                    ->label('Active ?')
                    ->required()
                    ->native(false)
                    ->options([
                        'Active' => 'Active',
                        'Inactive' => 'Inactive',
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member_id')
                    ->label('ID Member')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Member Name')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Phone Number'),
                TextColumn::make('address')
                    ->label('Address'),
                TextColumn::make('bonus_balance')
                    ->label('Bonus Balance')
                    ->money('IDR'),
                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn($state) => $state ? 'Active' : 'Inactive')
                    ->badge()
                    ->color(fn($state) => $state ? 'success' : 'danger'),
            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
                // Tables\Actions\DeleteAction::make(),

                Action::make('cashout')
                    ->label('Cashout')
                    ->icon('heroicon-o-currency-dollar')
                    ->modalHeading('Cashout Bonus Balance')
                    ->modalSubmitActionLabel('Confirm Cashout')
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Cashout Amount')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->prefix('Rp')
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('allBalance')
                                    ->label('All')
                                    ->icon('heroicon-o-queue-list')
                                    ->action(function (Forms\Set $set, $record) {
                                        $set('amount', $record->bonus_balance);
                                    })
                            ),
                    ])
                    ->action(function (array $data, $record): void {
                        DB::transaction(function () use ($data, $record) {
                            if ($data['amount'] > $record->bonus_balance) {
                                Notification::make()
                                    ->title('Insufficient Balance')
                                    ->danger()
                                    ->body('The cashout amount exceeds the current bonus balance.')
                                    ->send();
                                return;
                            }

                            // Kurangi saldo bonus
                            $record->bonus_balance -= $data['amount'];
                            $record->save();

                            // Catat transaksi cashout di tabel lain (opsional)
                            DB::table('cashouts')->insert([
                                'member_id' => $record->id,
                                'amount' => $data['amount'],
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Cashout Successful')
                                ->success()
                                ->body('Rp' . number_format($data['amount'], 0, ',', '.') . ' has been withdrawn successfully.')
                                ->send();
                        });
                    })
                    ->requiresConfirmation()
                    ->modalWidth('md'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageMemberships::route('/'),
        ];
    }
}
