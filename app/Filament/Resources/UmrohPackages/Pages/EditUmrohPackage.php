<?php

namespace App\Filament\Resources\UmrohPackages\Pages;

use App\Filament\Resources\UmrohPackages\UmrohPackageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUmrohPackage extends EditRecord
{
    protected static string $resource = UmrohPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
