<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\PersonResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\PersonResource;

class ManagePeople extends ManageRecords
{
    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return PersonResource::heads();
    }
}
