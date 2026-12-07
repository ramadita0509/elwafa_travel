<?php

namespace App\Filament\Resources\PaketLaPackages\Pages;

use App\Filament\Resources\PaketLaPackages\PaketLaPackageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePaketLaPackages extends ManageRecords
{
    protected static string $resource = PaketLaPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateDataUsing(fn (array $data): array => [...$data, 'type' => PaketLaPackageResource::productType()]),
        ];
    }
}
