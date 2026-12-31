<?php

namespace Paymenter\Extensions\Others\BloxentRegions\Admin\Resources;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentRegions\Models\Paper;

class PaperResource extends Resource
{
    protected static ?string $model = Paper::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-file-text-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Regions';

    protected static ?string $modelLabel = 'paper';

    protected static ?string $slug = 'bloxent-regions-papers';

    protected static ?int $navigationSort = 2;

    /** The words are kept beside it, one row for each version. */
    public static function keep(Paper $one, array $data): Paper
    {
        return DB::transaction(function () use ($one, $data): Paper {
            $one->fill(Arr::except($data, ['body', 'link']))->save();
            $one->write($data['body'] ?? null, $data['link'] ?? null);

            return $one;
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name')->required()->maxLength(120)->placeholder('Terms of service'),
            TextInput::make('says')->label('What people tick')->maxLength(500)->placeholder('I agree to the terms of service')->helperText('Empty: only the name. It always leads to the words.'),
            MarkdownEditor::make('body')->label('The words')->maxLength(200000)->requiredWithout('link'),
            TextInput::make('link')->label('Or the address where they are')->url()->maxLength(500)->helperText('With your words here, we can show later what exactly somebody agreed to. With an address only the address is kept.'),
            Select::make('products')->label('Only for these products')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())->placeholder('For all'),
            Toggle::make('consumers')->label('Not for companies with a checked VAT number'),
            Toggle::make('again')->label('Ask customers again when the words change')->helperText('On their dashboard. Nothing is turned off when they do not answer.'),
            Toggle::make('is_on')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->modifyQueryUsing(fn ($query) => $query->with('now'))->emptyStateHeading('No papers yet')->emptyStateDescription('What people agree to before they buy. The wording is up to you: let somebody who knows the law of your country read it.')
            ->columns([
                TextColumn::make('name')->label('Paper')->searchable()->description(fn (Paper $record): ?string => $record->says),
                TextColumn::make('version')->label('Version')->state(fn (Paper $record): ?int => $record->now?->number)->description(fn (Paper $record): ?string => $record->now?->created_at->toDateString()),
                TextColumn::make('many')->label('Agreed to this version')->state(fn (Paper $record): int => $record->now ? DB::table('ext_bloxent_regions_yes')->where('version_id', $record->now->id)->distinct()->count('user_id') : 0),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(fn (array $data, Paper $record): array => $data + ['body' => $record->now?->body, 'link' => $record->now?->link])->using(fn (Paper $record, array $data): Paper => self::keep($record, $data)),
                // Who agreed to something keeps the proof: turn it off instead.
                DeleteAction::make()->visible(fn (Paper $record): bool => ! DB::table('ext_bloxent_regions_yes')->whereIn('version_id', $record->versions()->select('id'))->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PaperResource\Pages\ManagePapers::route('/')];
    }
}
