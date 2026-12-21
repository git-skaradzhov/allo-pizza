<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DailyPizzaResource\Pages;
use App\Models\DailyPizza;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DailyPizzaResource extends Resource
{
    protected static ?string $model = DailyPizza::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Маркетинг';

    protected static ?string $navigationLabel = 'Пица на деня';

    protected static ?string $modelLabel = 'пица на деня';

    protected static ?string $pluralModelLabel = 'пица на деня';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->description('Показва се като първа карта на началната страница само на избраната дата. При клик излиза текстът с условията (важи за цели пици на място или по телефон, не се комбинира с други промоции). Можете да въведете няколко дни напред.')
                    ->schema([
                        Forms\Components\DatePicker::make('date')
                            ->label('Дата')
                            ->native(false)
                            ->displayFormat('d.m.Y, l')
                            ->locale('bg')
                            ->required()
                            ->default(today())
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'За тази дата вече има пица на деня.']),
                        Forms\Components\Select::make('product_id')
                            ->label('Пица')
                            ->options(fn (): array => Product::query()
                                ->with('category')
                                ->where('is_active', true)
                                ->orderBy('category_id')
                                ->orderBy('sort_order')
                                ->get()
                                ->groupBy(fn (Product $product) => $product->category?->name ?? 'Други')
                                ->map(fn ($products) => $products->pluck('name', 'id')->all())
                                ->all())
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('discount_percent')
                            ->label('Отстъпка')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(100)
                            ->suffix('%')
                            ->default(30)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активна')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\FileUpload::make('image')
                            ->label('Снимка на табелата (по желание)')
                            ->helperText('Ако няма снимка, се показва снимката на пицата с надпис за отстъпката. Приема JPG, PNG, WebP и GIF (анимацията се запазва).')
                            ->image()
                            ->disk('public')
                            ->directory('daily-pizza')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->maxSize(4096)
                            ->getUploadedFileUsing(fn (string $file): ?array => admin_media_upload_metadata($file))
                            ->visibility('public')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Дата')
                    ->formatStateUsing(fn ($state) => $state->locale('bg')->translatedFormat('d.m.Y, l'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Пица')
                    ->searchable(),
                Tables\Columns\TextColumn::make('discount_percent')
                    ->label('Отстъпка')
                    ->suffix('%'),
                Tables\Columns\ImageColumn::make('image')
                    ->label('Табела')
                    ->disk('public')
                    ->height(40),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активна')
                    ->boolean(),
            ])
            ->defaultSort('date', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListDailyPizzas::route('/'),
            'create' => Pages\CreateDailyPizza::route('/create'),
            'edit' => Pages\EditDailyPizza::route('/{record}/edit'),
        ];
    }
}
