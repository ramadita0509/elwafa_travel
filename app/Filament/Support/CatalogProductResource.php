<?php

namespace App\Filament\Support;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CatalogProductType;
use App\Models\CatalogProduct;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared admin screens for the Paket LA and Visa products, each scoped to its own type.
 */
abstract class CatalogProductResource extends Resource
{
    protected static ?string $model = CatalogProduct::class;

    abstract public static function productType(): CatalogProductType;

    /**
     * @return Builder<CatalogProduct>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::productType());
    }

    /**
     * @return array<string, string>
     */
    public static function regionOptions(): array
    {
        return CatalogListing::REGIONS[static::productType()->value] ?? [];
    }

    public static function form(Schema $schema): Schema
    {
        $type = static::productType();
        $regions = static::regionOptions();

        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')->label('Nama produk')->required()->maxLength(255),
                $regions === []
                    ? TextInput::make('region')->label('Negara (slug)')->placeholder('jepang')->helperText('Huruf kecil dan tanda hubung, dipakai di form pemesanan.')->required()->alphaDash()->maxLength(50)
                    : Select::make('region')->label('Tujuan')->options($regions)->required(),
                TextInput::make('subtitle')->label('Keterangan singkat')->maxLength(255),
                TextInput::make('badge')->label('Badge')->placeholder('Promo, New, Best Price')->maxLength(30),
                Select::make('min_pax')->label('Minimal pax')->options(array_combine(CatalogListing::PAX_TIERS, array_map(fn (int $pax): string => "{$pax} pax", CatalogListing::PAX_TIERS)))->default(5)->required(),
                TextInput::make('price_per_pax')->label('Harga /pax (5 pax)')->helperText('Harga rombongan 10+ pax otomatis lebih murah.')->prefix('Rp')->integer()->minValue(1)->required(),
                TagsInput::make('highlights')->label('Info singkat')->placeholder('Contoh: 6 hari, Bagasi 30 kg'),
                TagsInput::make('includes')->label($type === CatalogProductType::Visa ? 'Persyaratan dokumen' : 'Sudah termasuk'),
                FileUpload::make('image_path')
                    ->label('Foto destinasi')
                    ->helperText('Foto lanskap, maks 4 MB. Kosongkan untuk memakai foto bawaan negara tujuan.')
                    ->image()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('catalog')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->columnSpanFull(),
                Textarea::make('description')->label('Deskripsi')->rows(5)->columnSpanFull(),
                ...($type === CatalogProductType::PaketLa ? [
                    Repeater::make('itinerary')->label('Itinerary per hari')->defaultItems(0)->schema([
                        TextInput::make('title')->label('Judul hari')->placeholder('Tiba di Kairo – City Tour')->required()->maxLength(150),
                        Textarea::make('description')->label('Kegiatan')->rows(3)->required(),
                        TextInput::make('meals')->label('Makan')->placeholder('Pagi, Siang, Malam')->maxLength(50),
                    ])->itemLabel(fn (array $state): ?string => $state['title'] ?? null)->collapsible()->columnSpanFull(),
                ] : []),
                ...($type === CatalogProductType::Visa ? [
                    TextInput::make('original_price')->label('Harga coret (opsional)')->prefix('Rp')->integer()->minValue(1),
                    TextInput::make('processing_days')->label('Waktu pemrosesan')->suffix('hari')->integer()->minValue(1)->required(),
                    TextInput::make('validity')->label('Masa berlaku visa')->placeholder('90 hari')->maxLength(50)->required(),
                    Select::make('visa_kind')->label('Jenis visa')->options(array_combine(CatalogProduct::VISA_KINDS, CatalogProduct::VISA_KINDS))->required(),
                    Toggle::make('needs_appointment')->label('Butuh appointment'),
                    Toggle::make('needs_physical_passport')->label('Butuh paspor fisik'),
                    Repeater::make('faqs')->label('FAQ')->defaultItems(0)->schema([
                        TextInput::make('question')->label('Pertanyaan')->required()->maxLength(255),
                        Textarea::make('answer')->label('Jawaban')->rows(2)->required(),
                    ])->collapsible()->columnSpanFull(),
                ] : []),
                TextInput::make('sort_order')->label('Urutan tampil')->integer()->default(0)->required(),
                Toggle::make('is_active')->label('Tampilkan di website')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        $regions = static::regionOptions();

        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('title')->label('Produk')->weight('bold')->description(fn (CatalogProduct $record): ?string => $record->subtitle)->searchable(),
                TextColumn::make('region')->label('Tujuan')->formatStateUsing(fn (string $state): string => $regions[$state] ?? str($state)->headline()->value()),
                TextColumn::make('badge')->label('Badge')->badge()->placeholder('-'),
                TextColumn::make('min_pax')->label('Min. pax')->suffix(' pax')->sortable(),
                TextColumn::make('price_per_pax')->label('Harga /pax')->money('IDR', locale: 'id')->sortable(),
                ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->filters($regions === [] ? [] : [
                SelectFilter::make('region')->label('Tujuan')->options($regions),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
