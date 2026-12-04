<?php

namespace App\Filament\Resources\PromoBanners;

use App\Filament\Resources\PromoBanners\Pages\ManagePromoBanners;
use App\Models\PromoBanner;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Promo banners shown in the home page carousel.
 */
class PromoBannerResource extends Resource
{
    protected static ?string $model = PromoBanner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'banner promo';

    protected static ?string $pluralModelLabel = 'Banner Promo';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image_path')
                    ->label('Gambar banner')
                    ->helperText('Rasio sekitar 2:1, mis. 1200 × 620 px. Maks 4 MB.')
                    ->image()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('promo-banners')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('title')
                    ->label('Judul')
                    ->helperText('Dibacakan pembaca layar dan tampil di daftar admin.')
                    ->required()
                    ->maxLength(255),
                TextInput::make('link_url')
                    ->label('Link tujuan')
                    ->helperText('Mis. /paket-umroh atau URL lengkap. Kosongkan jika banner tidak bisa diklik.')
                    ->maxLength(2048),
                TextInput::make('sort_order')
                    ->label('Urutan tampil')
                    ->integer()
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Tampilkan di beranda')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image_path')->label('Banner')->disk('public')->imageHeight(56),
                TextColumn::make('title')->label('Judul')->weight('bold')->searchable(),
                TextColumn::make('link_url')->label('Link')->placeholder('-'),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePromoBanners::route('/'),
        ];
    }
}
