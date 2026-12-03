<?php

namespace App\Filament\Resources\UmrohPackages\Pages;

use App\Filament\Resources\UmrohPackages\UmrohPackageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUmrohPackages extends ListRecords
{
    protected static string $resource = UmrohPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
