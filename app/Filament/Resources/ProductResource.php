<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Products;
use Filament\Forms\Form;
use App\Models\Categories;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Resources\Resource;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Storage;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\ImageColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use App\Filament\Resources\ProductResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use App\Filament\Resources\ProductResource\RelationManagers;

class ProductResource extends Resource
{
    protected static ?string $model = Products::class;
    protected static ?string $navigationGroup = 'Main Data';
    protected static ?string $navigationLabel = 'Product';
    // protected static ?string $navigationParentItem = 'Product';
    protected static ?string $modelLabel = 'Product';
    protected static ?string $pluralModelLabel = 'Product';
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Card::make()
                    ->schema([
                        Grid::make()
                            ->schema([
                                Grid::make(3)->schema([
                                    Select::make('category_id')
                                        ->label('Category')
                                        ->relationship('category', 'name')
                                        ->native(false)
                                        ->required(),

                                    TextInput::make('item_code')
                                        ->label('Item Code')
                                        ->required()
                                        ->unique(ignoreRecord: true),

                                    TextInput::make('barcode')
                                        ->label('Barcode')
                                        ->required()
                                        ->unique(ignoreRecord: true),
                                ]),
                                Grid::make(2)->schema([
                                    TextInput::make('name')
                                        ->label('Product Name')
                                        ->required()
                                        ->maxLength(255)
                                        ->live(onBlur: true),

                                    Select::make('piece')
                                        ->label('Piece / Unit')
                                        ->required()
                                        ->native(false)
                                        ->options([
                                            'PCS' => 'PCS',
                                            '1/2 KG' => '1/2 KG',
                                            'DUS' => 'DUS',
                                            'PAK' => 'PAK',
                                        ]),
                                    TextInput::make('stock')
                                        ->label('Stock')
                                        ->numeric()
                                        ->required(),

                                    TextInput::make('merk')
                                        ->label('Merk')

                                ]),
                                Grid::make(1)->schema([
                                    FileUpload::make('image')
                                        ->label('Product Image')
                                        ->image()
                                        ->imageEditor()
                                        ->directory('products')
                                        ->required()
                                        ->visibility('public'),

                                    RichEditor::make('description')
                                        ->label('Description')
                                        ->required()
                                        ->columnSpanFull(),
                                ]),
                                Grid::make(2)->schema([
                                    TextInput::make('cost')
                                        ->label('Cost Price')
                                        ->numeric()
                                        ->prefix('Rp')
                                        ->required(),

                                    TextInput::make('selling_price')
                                        ->label('Selling Price')
                                        ->numeric()
                                        ->prefix('Rp')
                                        ->required(),

                                ]),
                                Toggle::make('is_active')
                                    ->label('Active Status')
                                    ->default(true),
                            ]),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->disk('public')
                    ->square(),
                TextColumn::make('item_code')->label('Item Code')
                    ->searchable()->copyable()->copyMessage('Item code copied')
                    ->copyMessageDuration(1000),
                TextColumn::make('name')->label('Product Name')
                    ->searchable(),
                TextColumn::make('category.name')->label('Category')
                    ->searchable(),
                TextColumn::make('piece')->label('Piece/unit')
                    ->searchable(),
                TextColumn::make('stock')->label('Stock'),
                TextColumn::make('cost')->label('Cost')
                    ->money('IDR', true)->sortable(),
                TextColumn::make('selling_price')->label('Selling Price')
                    ->money('IDR', true)->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->formatStateUsing(fn($state) => $state ? 'Active' : 'Inactive')
                    ->badge()
                    ->color(fn($state) => $state ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                Action::make('importProducts')
                    ->label('Import CSV')
                    ->button()
                    ->color('success')
                    ->icon('heroicon-o-folder')
                    ->form([
                        \Filament\Forms\Components\FileUpload::make('csv_file')
                            ->label('Upload CSV')
                            ->required()
                            ->acceptedFileTypes(['text/csv', 'text/plain']),
                    ])
                    ->action(function (array $data): void {
                        $path = storage_path('app/public/' . $data['csv_file']);
                        $file = fopen($path, 'r');
                        $header = fgetcsv($file);
                        $header = array_map(function ($value) {
                            return trim(preg_replace('/\x{FEFF}/u', '', $value));
                        }, $header);
                        while (($row = fgetcsv($file, 1000, ',')) !== false) {
                            $rowData = array_combine($header, $row);

                            $categoryName = trim($rowData['category_name'] ?? 'Uncategorized');

                            $category = Categories::firstOrCreate(['name' => $categoryName]);

                            // Simpan gambar jika ada URL
                            $imagePath = null;
                            if (!empty($rowData['image_url'])) {
                                try {
                                    $content = file_get_contents($rowData['image_url']);
                                    $fileName = 'products/' . Str::random(10) . '.jpg';
                                    Storage::disk('public')->put($fileName, $content);
                                    $imagePath = $fileName;
                                } catch (\Exception $e) {
                                    $imagePath = null; // skip jika URL invalid
                                }
                            }

                            // Simpan produk
                            Products::create([
                                'category_id'    => $category->id,
                                'item_code'      => $rowData['item_code'] ?? null,
                                'barcode'        => $rowData['barcode'] ?? null,
                                'image'          => $imagePath,
                                'name'           => $rowData['name'],
                                'slug'           => Str::slug($rowData['name']),
                                'description'    => $rowData['description'] ?? null,
                                'cost'           => $rowData['cost'] ?? 0,
                                'merk'           => $rowData['merk'] ?? null,
                                'stock'          => $rowData['stock'] ?? 0,
                                'selling_price'  => $rowData['selling_price'] ?? 0,
                                'is_active'      => $rowData['is_active'] ?? 1,
                                'piece'          => $rowData['piece'] ?? 'pcs',
                            ]);
                        }

                        fclose($file);

                        \Filament\Notifications\Notification::make()
                            ->title('Import Berhasil')
                            ->success()
                            ->body('Data produk berhasil diimport dari CSV.')
                            ->send();
                    })
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
