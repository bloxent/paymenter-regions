<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentRegions\Models\Business;
use Paymenter\Extensions\Others\BloxentRegions\Regions;
use Paymenter\Extensions\Others\BloxentRegions\Vat;

class BusinessResource extends Resource
{
    protected static ?string $model = Business::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-building-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $modelLabel = 'company';

    protected static ?string $pluralModelLabel = 'companies';

    protected static ?string $slug = 'bloxent-regions-companies';

    protected static ?int $navigationSort = 4;

    public const array STATES = ['wait' => 'No answer yet', 'good' => 'Valid', 'bad' => 'Not valid'];

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('No companies yet')
            ->description(Regions::home() ? null : 'Say in the settings of this extension where your company is. Until then everybody pays the normal tax.')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->searchable(),
                TextColumn::make('number')->label('Number')->searchable()->formatStateUsing(fn (Business $record): string => Vat::prefix($record->country).$record->number)->description(fn (Business $record): ?string => $record->name),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->description(fn (Business $record): ?string => $record->proof ? "Proof $record->proof" : null),
                TextColumn::make('tax')->label('Tax')->state(fn (Business $record): string => Regions::reverse($record->user) ? 'None, they pay it themselves' : 'Normal'),
                TextColumn::make('good_at')->label('Last yes')->since()->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('ask')->label('Ask again')->authorize('update')->action(fn (Business $record) => Notification::make()->title(self::STATES[Vat::ask($record)->state])->success()->send()),
                ActionGroup::make([DeleteAction::make()->modalDescription('From then on they pay the normal tax, until they put a number in again.')]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => BusinessResource\Pages\ManageBusinesses::route('/')];
    }
}
