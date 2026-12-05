<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi penagih')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('billing_name')
                            ->label('Nama / perusahaan')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('billing_email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('billing_phone')
                            ->label('Nomor telepon')
                            ->tel()
                            ->maxLength(30),
                    ]),
                Section::make('Rincian invoice')
                    ->columnSpanFull()
                    ->components([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Tambah item')
                            ->reorderableWithButtons()
                            ->columns(3)
                            ->components([
                                TextInput::make('description')
                                    ->label('Deskripsi')
                                    ->required()
                                    ->maxLength(500),
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('unit_price')
                                    ->label('Harga satuan')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->required(),
                            ]),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->maxLength(1000),
                    ]),
            ]);
    }
}
