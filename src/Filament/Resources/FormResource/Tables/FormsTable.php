<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Tables;

use Closure;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\FilaForms;
use FilaForms\Core\FilaFormsPlugin;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FormsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->query(FilaForms::formModel()::query())
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->searchable()
                    ->copyable()
                    ->copyMessage(__('filaforms::admin.notifications.url_copied')),
                IconColumn::make('active')
                    ->boolean(),
                TextColumn::make('settings.experience.displayMode')
                    ->label(__('filaforms::admin.table.columns.display_mode'))
                    ->icons([
                        'heroicon-o-document-text' => DisplayMode::SIMPLE,
                        'heroicon-o-numbered-list' => DisplayMode::WIZARD,
                    ])
                    ->sortable(),
                TextColumn::make('submissions_count')
                    ->counts('submissions')
                    ->label(__('filaforms::admin.table.columns.submissions_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ends_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('active'),
                SelectFilter::make('settings.experience.display_mode')
                    ->label(__('filaforms::admin.table.filters.display_mode'))
                    ->options(DisplayMode::class),
                Filter::make('has_submissions')
                    ->query(fn (Builder $query): Builder => $query->has('submissions')),
            ])
            ->emptyStateHeading(__('filaforms::admin.table.empty_states.no_forms.heading'))
            ->emptyStateDescription(__('filaforms::admin.table.empty_states.no_forms.description'))
            ->emptyStateIcon('heroicon-o-document-text');

        $configurator = FilaFormsPlugin::get()?->getFormsTableConfigurator();

        if ($configurator instanceof Closure) {
            return $configurator($table);
        }

        return $table;
    }
}
