<?php

namespace App\Filament\Resources;

use App\Enums\BannerPosition;
use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use App\Services\BannerImageProcessor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Маркетинг';

    protected static ?string $modelLabel = 'банер';

    protected static ?string $pluralModelLabel = 'банери';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Заглавие')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('subtitle')
                            ->label('Подзаглавие')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('image')
                            ->label(fn (Forms\Get $get): string => $get('position') === BannerPosition::HomeHero->value
                                ? 'Изображение (десктоп)'
                                : 'Изображение')
                            ->image()
                            ->disk('public')
                            ->directory('banners')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
                            ->getUploadedFileUsing(fn (string $file): ?array => admin_media_upload_metadata($file))
                            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, Forms\Get $get): string {
                                $preset = $get('position') === BannerPosition::HomeHero->value
                                    ? 'hero-desktop'
                                    : 'card';

                                return app(BannerImageProcessor::class)->store($file, $preset);
                            })
                            ->helperText(fn (Forms\Get $get): string => $get('position') === BannerPosition::HomeHero->value
                                ? 'Препоръчителен размер: 1920×800 px или по-широк (до 2560). Оригиналът се запазва; генерират се WebP варианти 1920/1600/1200/800.'
                                : 'По желание. Ако липсва, началната страница показва цветна промо карта. Оригиналът се запазва; генерират се WebP варианти 600/400.')
                            ->visibility('public'),
                        Forms\Components\FileUpload::make('mobile_image')
                            ->label('Изображение (мобилен)')
                            ->image()
                            ->disk('public')
                            ->directory('banners')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
                            ->getUploadedFileUsing(fn (string $file): ?array => admin_media_upload_metadata($file))
                            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                                return app(BannerImageProcessor::class)->store($file, 'hero-mobile');
                            })
                            ->helperText('Препоръчителен размер: около 1200×1200 px. По желание — ако липсва, се ползва десктопното. Оригиналът се запазва; генерират се WebP варианти 1200/800/480.')
                            ->visibility('public')
                            ->visible(fn (Forms\Get $get): bool => $get('position') === BannerPosition::HomeHero->value),
                        Forms\Components\Toggle::make('image_only')
                            ->label('Само изображение')
                            ->helperText(fn (Forms\Get $get): string => $get('position') === BannerPosition::HomeHero->value
                                ? 'Скрива текста и градиента върху hero банера. Използвай, когато текстът е вграден в самото изображение.'
                                : 'Скрива заглавието и тъмния слой върху малкото каре. Използвай, когато текстът е в самото изображение.')
                            ->default(false)
                            ->visible(fn (Forms\Get $get): bool => in_array($get('position'), [
                                BannerPosition::HomeHero->value,
                                BannerPosition::HomeSmallCards->value,
                            ], true)),
                        Forms\Components\Toggle::make('is_highlighted')
                            ->label('Акцентиран банер')
                            ->helperText('Цветна рамка обикаля карето с пулсиращ блясък, за да се набива на очи. Застава най-вляво в лентата.')
                            ->default(false)
                            ->visible(fn (Forms\Get $get): bool => $get('position') === BannerPosition::HomeSmallCards->value),
                        Forms\Components\Select::make('linked_promotion')
                            ->label('Свързан с промоция')
                            ->options(Banner::linkablePromotions())
                            ->placeholder('— няма —')
                            ->native(false)
                            ->helperText(fn (?Banner $record): string => 'Свързаният банер се показва само докато промоцията е включена и в датите си (Настройки на магазина). Датите тук са допълнително ограничение — обикновено ги оставете празни.'
                                .($record?->linked_promotion && ! $record->isLinkedPromotionRunning() ? ' ⚠ В момента промоцията е изключена — банерът не се показва.' : '')),
                        Forms\Components\TextInput::make('button_text')
                            ->label('Текст на бутона')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('button_url')
                            ->label('URL на бутона')
                            ->helperText('Може да бъде вътрешен линк, напр. /menu или /product/margarita.')
                            ->maxLength(255),
                        Forms\Components\Select::make('position')
                            ->label('Позиция')
                            ->options(collect(BannerPosition::cases())->mapWithKeys(
                                fn (BannerPosition $position) => [$position->value => $position->label()]
                            ))
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Подредба')
                            ->numeric()
                            ->default(0),
                        Forms\Components\DateTimePicker::make('starts_at')
                            ->label('Начало')
                            ->seconds(false),
                        Forms\Components\DateTimePicker::make('ends_at')
                            ->label('Край')
                            ->seconds(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Изображение')
                    ->getStateUsing(fn (Banner $record): ?string => admin_media_url($record->image)),
                Tables\Columns\TextColumn::make('title')
                    ->label('Заглавие')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('position')
                    ->label('Позиция')
                    ->formatStateUsing(fn (BannerPosition $state): string => $state->label())
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->sortable(),
                Tables\Columns\TextColumn::make('linked_promotion')
                    ->label('Промоция')
                    ->formatStateUsing(fn (?string $state, Banner $record): string => (Banner::linkablePromotions()[$state] ?? $state)
                        .($record->isLinkedPromotionRunning() ? '' : ' (изкл.)'))
                    ->badge()
                    ->color(fn (Banner $record): string => $record->isLinkedPromotionRunning() ? 'success' : 'gray')
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('is_highlighted')
                    ->label('Акцент')
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Подредба')
                    ->sortable(),
                Tables\Columns\TextColumn::make('starts_at')
                    ->label('Начало')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Край')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                Tables\Filters\SelectFilter::make('position')
                    ->label('Позиция')
                    ->options(collect(BannerPosition::cases())->mapWithKeys(
                        fn (BannerPosition $position) => [$position->value => $position->label()]
                    )),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Активен'),
            ])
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

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }
}
