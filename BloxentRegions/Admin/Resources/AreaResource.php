<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Paymenter\Extensions\Others\BloxentRegions\Models\Area;
use Paymenter\Extensions\Others\BloxentRegions\Regions;
use Paymenter\Extensions\Others\BloxentRegions\Report;
use Paymenter\Extensions\Others\BloxentRegions\Split;
use Paymenter\Extensions\Others\BloxentRegions\World;

class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-pie-chart-2-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $navigationLabel = 'Taxes by state';

    protected static ?string $modelLabel = 'tax of a state';

    protected static ?string $pluralModelLabel = 'taxes by state';

    protected static ?string $slug = 'bloxent-regions-states';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('country')->label('Country')->options(Regions::names(...))->searchable()->required(),
            TextInput::make('code')->label('Short name of the state')->placeholder('QC')->maxLength(10)->regex('/^[A-Za-z0-9]*$/')->helperText('Empty: the whole country, for a tax out of several parts.')
                ->dehydrateStateUsing(fn (?string $state): string => strtoupper(trim((string) $state)))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get): Unique => $rule->where('country', $get('country'))),
            TextInput::make('name')->label('Name, as customers read it')->placeholder('Quebec')->required()->maxLength(100)->columnSpanFull(),
            Repeater::make('parts')->label('Taxes')->columns(2)->columnSpanFull()->defaultItems(1)->maxItems(5)->addActionLabel('One more part')->reorderable()
                ->schema([
                    TextInput::make('name')->label('Name')->placeholder('GST')->required()->maxLength(30)->regex('/^[^+%]+$/')->validationMessages(['regex' => 'Without + and %.']),
                    TextInput::make('rate')->label('Rate in per cent')->numeric()->required()->gt(0)->maxValue(100)->step(0.0001)->placeholder('5'),
                ])->helperText('The parts are added up. Both stand on the bill. None at all: no tax is taken here.'),
            TextInput::make('goal')->label('Tell me when sales here come near')->numeric()->minValue(1)->maxValue(99999999999)->suffix(fn (): string => (string) config('settings.default_currency'))->columnSpanFull()->helperText('Many states want tax only from those who sell more than a certain sum there. Write the sum, and the list shows how far you are in the last twelve months.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $year = fn (Area $record): ?float => Report::year($record->country, $record->code);

        return $table->defaultSort('name')->emptyStateHeading('No states yet')->emptyStateDescription('Only for countries where the tax is another one in each state, or has several parts.')
            ->columns([
                TextColumn::make('name')->label('State')->searchable()->sortable()->description(fn (Area $record): string => (Regions::names()[$record->country] ?? $record->country).($record->code === '' ? ', the whole country' : ", $record->code")),
                TextColumn::make('tax')->label('Tax')->state(fn (Area $record): string => $record->parts ? Split::rate($record->parts).' %' : 'None')->description(fn (Area $record): ?string => count($record->parts ?? []) > 1 ? Split::name($record->parts) : ($record->parts[0]['name'] ?? null)),
                TextColumn::make('year')->label('Last twelve months')->state(fn (Area $record): string => ($sum = $year($record)) === null ? 'No exchange rate yet' : number_format($sum, 2).' '.config('settings.default_currency'))
                    ->color(fn (Area $record): ?string => $record->goal && ($sum = $year($record)) !== null ? match (true) {
                        $sum >= $record->goal => 'danger', $sum >= $record->goal * 0.8 => 'warning', default => null,
                    } : null)
                    ->description(fn (Area $record): ?string => $record->goal ? (($sum = $year($record)) >= $record->goal ? 'Over ' : ($sum >= $record->goal * 0.8 ? 'Near ' : 'Of ')).number_format($record->goal, 2) : null),
            ])
            ->filters([SelectFilter::make('country')->label('Country')->options(fn (): array => array_intersect_key(Regions::names(), array_flip(Area::distinct()->pluck('country')->all())))])
            ->recordActions([EditAction::make(), DeleteAction::make()->modalDescription('People there pay the rate of the country from then on. Bills that are paid stay as they are.')]);
    }

    /** @return list<Action> */
    public static function heads(): array
    {
        return [
            Action::make('canada')->label('Provinces of Canada')->color('gray')->visible(fn (): bool => static::canCreate())
                ->modalDescription('All 13 provinces and territories, as canada.ca had them on '.World::DAY.'. Look them over afterwards.')
                ->schema([
                    Checkbox::make('own')->label('With the taxes of British Columbia, Manitoba, Quebec and Saskatchewan')->helperText('Only if you are registered there. Otherwise people there pay GST alone.'),
                    Checkbox::make('change')->label('Change those that are there already'),
                ])
                ->action(function (array $data): void {
                    [$new, $changed] = World::canada((bool) $data['own'], (bool) $data['change']);
                    Notification::make()->title("New: $new. Changed: $changed.")->body(config('settings.tax_enabled') ? null : 'Taxes are still off in the settings of Paymenter.')->success()->send();
                }),
            CreateAction::make()->label('New'),
        ];
    }

    public static function getPages(): array
    {
        return ['index' => AreaResource\Pages\ManageAreas::route('/')];
    }
}
