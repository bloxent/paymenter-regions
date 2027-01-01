<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use App\Models\Currency;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentRegions\Following;
use Paymenter\Extensions\Others\BloxentRegions\Models\Follow;
use Paymenter\Extensions\Others\BloxentRegions\Money;
use Paymenter\Extensions\Others\BloxentRegions\Rates;

class FollowResource extends Resource
{
    protected static ?string $model = Follow::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-exchange-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $navigationLabel = 'Prices that follow';

    protected static ?string $modelLabel = 'money that follows';

    protected static ?string $pluralModelLabel = 'prices that follow';

    protected static ?string $slug = 'bloxent-regions-prices';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        $money = fn (): array => Currency::pluck('name', 'code')->all();

        return $schema->columns(2)->components([
            Select::make('from')->label('You write prices in')->options($money)->default(fn (): ?string => config('settings.default_currency'))->required()->selectablePlaceholder(false),
            Select::make('to')->label('These follow')->options($money)->required()->different('from')->unique(ignoreRecord: true)->validationMessages(['different' => 'Choose another money.', 'unique' => 'This money follows already.'])
                // A money that follows one that follows itself would never come to rest.
                ->rule(fn ($get, ?Follow $record) => function (string $name, $value, $fail) use ($get, $record): void {
                    if (Follow::whereKeyNot($record?->id ?? 0)->where(fn ($query) => $query->where('from', $value)->orWhere('to', $get('from')))->exists()) {
                        $fail('One of the two stands on the other side already. Let all of them follow the same money.');
                    }
                }),
            TextInput::make('extra')->label('On top, in per cent')->numeric()->default(0)->required()->minValue(-50)->maxValue(100)->helperText('For what your bank takes, for example 2.'),
            Select::make('ending')->label('Prices end with')->options(Money::ENDINGS)->default('99')->selectablePlaceholder(false),
            Select::make('every')->label('How often')->options(Following::EVERY)->default('week')->required()->selectablePlaceholder(false),
            TextInput::make('step')->label('Only when it moved by, in per cent')->numeric()->default(2)->required()->minValue(0)->maxValue(50)->helperText('So that prices do not change all the time.'),
            TextInput::make('own')->label('Your own rate')->numeric()->gt(0)->maxValue(100000000)->columnSpanFull()->helperText('Empty: the reference rate of the European Central Bank. It has about 30 kinds of money. For others, write how many of the second are one of the first.'),
            Toggle::make('is_on')->label('On')->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $day = Rates::day();

        return $table->defaultSort('to')->emptyStateHeading('No money follows yet')->emptyStateDescription('Write your prices in one money, and the others follow the exchange rate by themselves.')
            ->description($day ? 'Reference rates of the European Central Bank of '.$day->isoFormat('LL').', with what you put on top and the ending you chose. Services people have already keep their price.' : 'Services people have already keep their price.')
            ->columns([
                TextColumn::make('to')->label('Money')->formatStateUsing(fn (Follow $record): string => "$record->to follows $record->from")->description(fn (Follow $record): string => (Following::EVERY[$record->every] ?? $record->every).($record->extra ? ", $record->extra % on top" : '')),
                TextColumn::make('rate')->label('Rate now')->formatStateUsing(fn (Follow $record): string => "1 $record->from = ".round($record->rate, 4)." $record->to")->placeholder('Not yet')->description(fn (Follow $record): ?string => $record->own ? 'Your own rate' : null),
                TextColumn::make('state')->label('Last time')->state(fn (Follow $record): string => $record->is_on ? (Following::STATES[$record->state] ?? $record->state) : 'Off')->color(fn (Follow $record): ?string => $record->is_on && in_array($record->state, ['none', 'jump', 'gone'], true) ? 'danger' : null)->description(fn (Follow $record): ?string => $record->looked_at ? $record->looked_at->diffForHumans().($record->many ? ", $record->many prices" : '') : null),
                TextColumn::make('hand')->label('Written by hand')->state(fn (Follow $record): int => Following::byHand($record))->description(fn (Follow $record, $state): ?string => $state ? 'They stay as they are' : null),
            ])
            ->recordActions([
                Action::make('now')->label('Now')->authorize('update')
                    ->requiresConfirmation()->modalHeading('Write the prices now')->modalDescription(fn (Follow $record): string => $record->state === 'jump' ? 'The rate has moved by more than '.Following::JUMP.' % since the last time. Press only if that is right: all prices change.' : 'All prices that follow are written at the rate of today.')
                    ->action(function (Follow $record): void {
                        $record->own || Rates::fetch();
                        [$state, $many] = Following::run($record, true);
                        Notification::make()->title(Following::STATES[$state])->body("Prices: $many.")->status($state === 'moved' ? 'success' : 'warning')->send();
                    }),
                EditAction::make()->after(fn (Follow $record) => $record->wasChanged(['from', 'extra', 'ending', 'own']) ? $record->forceFill(['rate' => null, 'looked_at' => null, 'state' => 'new'])->saveQuietly() : null),
                ActionGroup::make([
                    Action::make('take')->label('Let all prices follow')->icon('ri-link')->authorize('update')->requiresConfirmation()->modalDescription(fn (Follow $record): string => 'The '.Following::byHand($record).' prices written by hand are overwritten the next time.')
                        ->action(function (Follow $record): void {
                            Following::take($record);
                            $record->forceFill(['rate' => null, 'looked_at' => null, 'state' => 'new'])->save();
                            Notification::make()->title('They follow from now on')->success()->send();
                        }),
                    DeleteAction::make()->modalDescription('The prices stay as they are now.'),
                ]),
            ]);
    }

    /** @return list<Action> */
    public static function heads(): array
    {
        return [CreateAction::make()->label('New')];
    }

    public static function getPages(): array
    {
        return ['index' => FollowResource\Pages\ManageFollows::route('/')];
    }
}
