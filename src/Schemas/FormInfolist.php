<?php

declare(strict_types=1);

namespace FilaForms\Core\Schemas;

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\FormAnalyticsService;
use FilaForms\Core\Support\Features;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\IconPosition;
use Illuminate\Support\HtmlString;

class FormInfolist
{
    public static function configure(Schema $schema, ?Form $form): Schema
    {
        if (! $form instanceof Form) {
            return $schema->components([]);
        }

        $sections = [
            Section::make(__('filaforms::admin.infolist_sections.details'))
                ->grow()
                ->collapsible()
                ->persistCollapsed()
                ->schema([
                    Grid::make(2)
                        ->schema([
                            IconEntry::make('active')->boolean()->state($form->active),
                            TextEntry::make('starts_at')
                                ->state($form->starts_at)
                                ->dateTime('M j, Y g:i A')
                                ->placeholder(__('filaforms::admin.analytics.no_start_date')),
                            TextEntry::make('ends_at')
                                ->state($form->ends_at)
                                ->dateTime('M j, Y g:i A')
                                ->placeholder(__('filaforms::admin.analytics.no_end_date')),
                        ]),
                ]),
        ];

        if (Features::enabled(FilaFormsFeature::ANALYTICS)) {
            $analytics = $form->getAnalytics();

            $sections[] = Section::make(__('filaforms::admin.infolist_sections.analytics'))
                ->grow()
                ->columnSpanFull()
                ->collapsible()
                ->persistCollapsed()
                ->schema([
                    Grid::make(3)
                        ->extraAttributes([
                            'class' => 'mb-1',
                        ])
                        ->schema([
                            TextEntry::make('analytics_views')
                                ->label(__('filaforms::admin.analytics.views'))
                                ->icon('heroicon-o-eye')
                                ->state($analytics['views']),

                            TextEntry::make('analytics_starts')
                                ->label(__('filaforms::admin.analytics.starts'))
                                ->icon('heroicon-o-play-circle')
                                ->state($analytics['starts']),

                            TextEntry::make('analytics_submissions')
                                ->label(__('filaforms::admin.analytics.submissions'))
                                ->icon('heroicon-o-check-circle')
                                ->state($analytics['submissions']),
                        ]),

                    Flex::make([
                        TextEntry::make('analytics_completion_rate')
                            ->label(__('filaforms::admin.analytics.completion_rate'))
                            ->state($analytics['completion_rate'])
                            ->columnSpanFull()
                            ->iconPosition(IconPosition::Before)
                            ->icon('heroicon-o-chart-bar')
                            ->formatStateUsing(function (string $state): HtmlString {
                                $color = match (true) {
                                    $state >= 70 => 'green',
                                    $state >= 40 => 'yellow',
                                    default => 'red'
                                };

                                return new HtmlString('<span class="ml-1 font-medium text-'.$color.'-600">'.$state.'%</span>');
                            })->grow(),

                        TextEntry::make('analytics_avg_time')
                            ->label(__('filaforms::admin.analytics.avg_time_complete'))
                            ->columnSpanFull()
                            ->state($analytics['avg_time_to_complete'])
                            ->icon('heroicon-o-clock')
                            ->formatStateUsing(fn (?int $state): HtmlString => new HtmlString(
                                '<span class="font-medium ml-1 text-purple-600">'.FormAnalyticsService::formatDuration($state).'</span>'
                            )),
                    ]),
                ]);
        }

        return $schema->components([
            Flex::make($sections)->columnSpanFull()->from('lg'),
        ]);
    }
}
