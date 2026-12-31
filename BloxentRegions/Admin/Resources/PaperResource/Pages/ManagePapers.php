<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\PaperResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentRegions\Admin\Resources\PaperResource;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;

class ManagePapers extends ManageRecords
{
    protected static string $resource = PaperResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New')->using(fn (array $data): Paper => PaperResource::keep(new Paper, $data))];
    }
}
