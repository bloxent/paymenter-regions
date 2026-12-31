<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;
use Paymenter\Extensions\Others\BloxentRegions\Models\Yes;
use Paymenter\Extensions\Others\BloxentRegions\Regions;

class YesResource extends Resource
{
    protected static ?string $model = Yes::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-quill-pen-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $modelLabel = 'agreement';

    protected static ?string $pluralModelLabel = 'agreements';

    protected static ?string $slug = 'bloxent-regions-agreed';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['version.paper', 'user', 'proof']))->emptyStateHeading('Nobody agreed to anything yet')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->searchable()->placeholder('Deleted'),
                TextColumn::make('says')->label('Ticked')->wrap()->description(fn (Yes $record): string => 'Version '.$record->version->number),
                TextColumn::make('order_id')->label('Order')->placeholder('On the dashboard'),
                TextColumn::make('proof.country')->label('Country')->formatStateUsing(fn (string $state): string => Regions::names()[$state] ?? $state)->placeholder('Not said')->description(fn (Yes $record): ?string => $record->proof?->seen ? 'Seen from '.(Regions::names()[$record->proof->seen] ?? $record->proof->seen) : null),
                TextColumn::make('at')->label('When')->dateTime()->sortable(),
            ])
            ->filters([SelectFilter::make('paper')->label('Paper')->options(fn (): array => Paper::pluck('name', 'id')->all())->query(fn ($query, array $data) => $query->when($data['value'] ?? null, fn ($some, $id) => $some->whereHas('version', fn ($version) => $version->where('paper_id', $id))))])
            ->recordActions([Action::make('read')->label('The words')->modalHeading(fn (Yes $record): string => $record->version->paper->name.', version '.$record->version->number)->modalContent(fn (Yes $record): HtmlString => new HtmlString($record->version->body ? Str::markdown($record->version->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) : e($record->version->link)))->modalSubmitAction(false)]);
    }

    public static function getPages(): array
    {
        return ['index' => YesResource\Pages\ManageYes::route('/')];
    }
}
