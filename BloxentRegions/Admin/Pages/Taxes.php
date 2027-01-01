<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Pages;

use App\Models\Currency;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentRegions\Eu;
use Paymenter\Extensions\Others\BloxentRegions\Money;
use Paymenter\Extensions\Others\BloxentRegions\Regions;
use Paymenter\Extensions\Others\BloxentRegions\Report;
use Paymenter\Extensions\Others\BloxentRegions\World;

class Taxes extends Page
{
    protected string $view = 'bxregions::taxes';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-percent-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $title = 'Taxes by country';

    protected static ?string $slug = 'bloxent-regions-taxes';

    protected static ?int $navigationSort = 5;

    #[Url]
    public string $quarter = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxregions.view');
    }

    private function chosen(): string
    {
        $all = Report::quarters();

        return isset($all[$this->quarter]) ? $this->quarter : array_key_first($all);
    }

    protected function getHeaderActions(): array
    {
        $may = (bool) auth()->user()?->hasPermission('admin.bxregions.update');
        $money = fn (): array => Currency::pluck('name', 'code')->all();

        return [
            Action::make('rates')->label('Write the rates of the EU')->color('gray')->visible($may)
                ->modalDescription('The normal rate of each of the 27 countries, as europa.eu gave them on '.Eu::DAY.'. Look them over afterwards under Tax rates: they change now and then.')
                ->schema([
                    Select::make('home')->label('Which rate')->options(['' => 'Each country its own'] + collect(Eu::names())->map(fn (string $name, string $code): string => "$name for all: ".Eu::RATES[$code].' %')->all())->default('')->selectablePlaceholder(false)->helperText('Small shops may often take their own rate for all of the EU until they sell more than 10,000 euros a year to other countries. Ask your tax adviser.'),
                    Checkbox::make('change')->label('Change those that are there already'),
                ])
                ->action(function (array $data): void {
                    [$new, $changed] = Eu::write($data['home'] ?: null, (bool) $data['change']);
                    Notification::make()->title("New: $new. Changed: $changed.")->body(config('settings.tax_enabled') ? null : 'Taxes are still off in the settings of Paymenter.')->success()->send();
                }),
            Action::make('world')->label('Rates of other countries')->color('gray')->visible($may)
                ->modalDescription('Countries outside the EU, as public lists had them on '.World::DAY.'. Choose only those where you have to take tax: mostly your own, and those where you are registered. Look them over afterwards under Tax rates.')
                ->schema([
                    Select::make('countries')->label('Countries')->multiple()->searchable()->required()->options(World::names(...)),
                    Checkbox::make('change')->label('Change those that are there already'),
                ])
                ->action(function (array $data): void {
                    [$new, $changed] = World::write((array) $data['countries'], (bool) $data['change']);
                    Notification::make()->title("New: $new. Changed: $changed.")->body(config('settings.tax_enabled') ? null : 'Taxes are still off in the settings of Paymenter.')->success()->send();
                }),
            Action::make('prices')->label('Prices in another money')->color('gray')->visible($may)
                ->schema([
                    Select::make('from')->label('From')->options($money)->default(fn (): ?string => config('settings.default_currency'))->required(),
                    Select::make('to')->label('To')->options($money)->required()->different('from'),
                    TextInput::make('rate')->label('One of the first is so many of the second')->numeric()->required()->gt(0)->maxValue(1000000)->placeholder('0.92')->helperText('For prices that follow the exchange rate by themselves, go to Prices that follow.'),
                    Select::make('ending')->label('Prices end with')->options(Money::ENDINGS)->default('99')->selectablePlaceholder(false),
                    Checkbox::make('change')->label('Change those that are there already')->helperText('Services people have already keep their price.'),
                ])
                ->action(function (array $data): void {
                    [$new, $changed] = Money::write($data['from'], $data['to'], (float) $data['rate'], (string) $data['ending'], (bool) $data['change']);
                    Notification::make()->title("New: $new. Changed: $changed.")->success()->send();
                }),
            Action::make('list')->label('Download')->color('gray')->icon('ri-download-line')->action(function () {
                $rows = Report::rows($this->chosen());

                return response()->streamDownload(function () use ($rows): void {
                    $out = fopen('php://output', 'w');
                    fputcsv($out, ['country', 'state', 'rate', 'parts', 'vat_number', 'currency', 'with_tax', 'tax', 'without_tax'], ';', '"', '');
                    foreach ($rows as $one) {
                        fputcsv($out, [$one['country'], $one['area'], $one['rate'], collect($one['parts'])->map(fn (float $sum, string $name): string => "$name: ".number_format($sum, 2, '.', ''))->join(', '), $one['number'], $one['currency'], ...array_map(fn (string $key): string => number_format($one[$key], 2, '.', ''), ['gross', 'tax', 'net'])], ';', '"', '');
                    }
                }, 'taxes-'.$this->chosen().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            }),
        ];
    }

    protected function getViewData(): array
    {
        [$companies, $people] = collect(Report::rows($this->chosen()))->partition(fn (array $one): bool => $one['number'] !== null);

        return ['quarters' => Report::quarters(), 'chosen' => $this->chosen(), 'parts' => array_filter(['People and companies who paid tax' => $people, 'Companies who pay it themselves' => $companies], fn ($rows): bool => $rows->isNotEmpty()), 'names' => Regions::names(), 'union' => ($year = Report::union(now()->year)) ? [now()->year => $year, now()->year - 1 => Report::union(now()->year - 1)] : []];
    }
}
