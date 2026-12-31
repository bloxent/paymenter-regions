<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use App\Models\Currency;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentRegions\Eu;
use Paymenter\Extensions\Others\BloxentRegions\Models\Region;
use Paymenter\Extensions\Others\BloxentRegions\Regions;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-map-2-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $modelLabel = 'region';

    protected static ?string $slug = 'bloxent-regions-regions';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $languages = (array) config('settings.allowed_languages', []);

        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name')->required()->maxLength(100)->placeholder('Euro countries'),
            Select::make('countries')->label('Countries')->multiple()->required()->searchable()->options(fn (): array => [Region::REST => 'All countries no other region has'] + Regions::names())->hintAction(\Filament\Actions\Action::make('eu')->label('All of the EU')->action(fn ($set, $get) => $set('countries', array_values(array_unique([...($get('countries') ?? []), ...array_keys(Eu::RATES)]))))),
            Select::make('currency')->label('Their money')->options(fn (): array => Currency::pluck('name', 'code')->all())->placeholder('As everywhere')->helperText('People can still choose another one. Every product needs a price in it.'),
            Select::make('language')->label('Their language')->options(array_combine($languages, $languages))->placeholder('As everywhere'),
            Select::make('without')->label('These products are not sold there')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all()),
            Toggle::make('closed')->label('Nothing is sold there')->helperText('Services people have there already go on, with their bills.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->emptyStateHeading('No regions yet')->emptyStateDescription('Without one it is the same everywhere.')
            ->columns([
                TextColumn::make('name')->label('Region')->searchable(),
                TextColumn::make('where')->label('Countries')->state(fn (Region $record): string => collect($record->countries)->map(fn (string $one): string => $one === Region::REST ? 'All others' : (Regions::names()[$one] ?? $one))->join(', '))->limit(70)->wrap(),
                TextColumn::make('currency')->label('Money')->placeholder('The same')->description(fn (Region $record): ?string => $record->currency && ($many = Regions::without($record->currency)) ? "$many prices are missing in it" : null),
                TextColumn::make('language')->label('Language')->placeholder('The same'),
                TextColumn::make('sells')->label('Sells')->state(fn (Region $record): string => $record->closed ? 'Nothing' : ($record->without ? 'All but '.count($record->without) : 'All')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => RegionResource\Pages\ManageRegions::route('/')];
    }
}
