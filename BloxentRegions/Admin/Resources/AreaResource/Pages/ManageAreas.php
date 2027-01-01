<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\AreaResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\AreaResource;

class ManageAreas extends ManageRecords
{
    protected static string $resource = AreaResource::class;

    protected function getHeaderActions(): array
    {
        return AreaResource::heads();
    }
}
