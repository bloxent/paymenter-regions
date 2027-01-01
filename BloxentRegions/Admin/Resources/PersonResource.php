<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Paymenter\Extensions\Others\BloxentRegions\Models\Person;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-user-star-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $navigationLabel = 'Without tax';

    protected static ?string $modelLabel = 'customer without tax';

    protected static ?string $pluralModelLabel = 'customers without tax';

    protected static ?string $slug = 'bloxent-regions-without';

    protected static ?int $navigationSort = 7;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('without', true)->with('user');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('user_id')->label('Customer')->required()->searchable()->disabledOn('edit')
                ->getSearchResultsUsing(fn (string $search): array => User::where('email', 'like', '%'.addcslashes($search, '%_\\').'%')->limit(20)->pluck('email', 'id')->all())
                ->getOptionLabelUsing(fn ($value): ?string => User::find($value)?->email),
            TextInput::make('why')->label('Why, as it stands on their bills')->required()->maxLength(250)->placeholder('Exempt: resale certificate 12-3456'),
            DatePicker::make('until')->label('Until')->helperText('The last day. Empty: until you end it.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->emptyStateHeading('Nobody yet')->emptyStateDescription('Resellers, schools, companies outside the EU: whoever showed you a paper that lets them buy without tax.')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->searchable(),
                TextColumn::make('why')->label('Why')->wrap()->searchable(),
                TextColumn::make('until')->label('Until')->date()->placeholder('You end it')->color(fn (Person $record): ?string => $record->until?->lt(today()) ? 'danger' : null)->description(fn (Person $record): ?string => $record->until?->lt(today()) ? 'Over, they pay tax again' : null),
            ])
            ->recordActions([
                EditAction::make(),
                // The state they live in stays.
                Action::make('end')->label('End it')->color('danger')->requiresConfirmation()->authorize('update')->modalDescription('From then on they pay the normal tax.')->action(fn (Person $record) => $record->update(['without' => false, 'why' => null, 'until' => null])),
            ]);
    }

    /** @return list<Action> */
    public static function heads(): array
    {
        return [CreateAction::make()->label('New')->using(fn (array $data): Person => Person::updateOrCreate(['user_id' => $data['user_id']], ['without' => true, 'why' => $data['why'], 'until' => $data['until'] ?? null]))];
    }

    public static function getPages(): array
    {
        return ['index' => PersonResource\Pages\ManagePeople::route('/')];
    }
}
