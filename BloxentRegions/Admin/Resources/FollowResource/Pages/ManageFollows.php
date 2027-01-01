<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\FollowResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\FollowResource;

class ManageFollows extends ManageRecords
{
    protected static string $resource = FollowResource::class;

    protected function getHeaderActions(): array
    {
        return FollowResource::heads();
    }
}
