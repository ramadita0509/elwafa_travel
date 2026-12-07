<?php

namespace App\Filament\Resources\VisaProducts\Pages;

use App\Filament\Resources\VisaProducts\VisaProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVisaProducts extends ManageRecords
{
    protected static string $resource = VisaProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'type' => VisaProductResource::productType()]),
        ];
    }
}
