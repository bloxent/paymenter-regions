<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\RegionResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\RegionResource;

class ManageRegions extends ManageRecords
{
    protected static string $resource = RegionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New')];
    }
}
