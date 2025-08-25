<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Cashout;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\CashoutResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\CashoutResource\RelationManagers;

class CashoutResource extends Resource
{
    protected static ?string $model = Cashout::class;

    protected static ?string $navigationGroup = 'Report';
    protected static ?string $navigationLabel = 'Cashout';
    protected static ?string $modelLabel = 'Cashout';
    protected static ?string $pluralModelLabel = 'Cashout';
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.name')->label('Name')->searchable(),
                TextColumn::make('amount')->label('Amount')->searchable()->money('idr', true),
                TextColumn::make('created_at')->label('Date & Time')->dateTime('d M Y H:i'),
            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashouts::route('/'),
            'create' => Pages\CreateCashout::route('/create'),
            'edit' => Pages\EditCashout::route('/{record}/edit'),
        ];
    }
}
