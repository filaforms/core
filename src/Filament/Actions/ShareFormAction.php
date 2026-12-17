<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Actions;

use FilaForms\Core\Data\Experience\FormExperienceData;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Support\Utils;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\Width;
use Illuminate\Support\HtmlString;

class ShareFormAction extends Action
{
    public static function getDefaultName(): string
    {
        return 'share';
    }

    public static function saveShareSettings(array $data, Form $record): void
    {
        $settings = $record->settings ?? FormSettingsData::createDefault();

        $experienceData = FormExperienceData::from([
            ...$settings->experience->toArray(),
            'one_per_person' => $data['one_per_person'] ?? false,
            'max_submissions' => isset($data['max_submissions']) ? (int) $data['max_submissions'] : null,
            'form_closed_message' => $data['form_closed_message'] ?? null,
        ]);

        $record->update([
            'active' => $data['active'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'settings' => new FormSettingsData(experience: $experienceData),
        ]);
    }

    private function arePublicRoutesAvailable(): bool
    {
        return Utils::areRoutesEnabled();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('filaforms::admin.share_modal.title'))
            ->icon('heroicon-o-share')
            ->color('primary')
            ->size(Size::Small)
            ->badge(fn (Form $record): ?string => $record->active ? '●︎' : null)
            ->badgeColor(fn (Form $record): string => $record->active ? 'success' : 'gray')
            ->modalHeading(__('filaforms::admin.share_modal.title'))
            ->modalDescription(__('filaforms::admin.share_modal.description'))
            ->modalWidth(Width::TwoExtraLarge)
            ->fillForm(fn (Form $record): array => [
                'active' => $record->active,
                'starts_at' => $record->starts_at,
                'ends_at' => $record->ends_at,
                'one_per_person' => $record->settings?->experience->onePerPerson ?? false,
                'max_submissions' => $record->settings?->experience->maxSubmissions ?? null,
                'form_closed_message' => $record->settings?->experience->formClosedMessage ?? null,
                'form_url' => $this->arePublicRoutesAvailable() ? route('filaforms.public.show', $record->id) : null,
            ])
            ->schema([
                Grid::make(3)
                    ->schema([
                        Toggle::make('active')
                            ->label(__('filaforms::admin.form.fields.active.label'))
                            ->helperText(__('filaforms::admin.form.fields.active.help'))
                            ->live(),
                        Toggle::make('one_per_person')
                            ->label(__('filaforms::admin.form.fields.one_per_person.label'))
                            ->helperText(__('filaforms::admin.form.fields.one_per_person.help'))
                            ->default(false)
                            ->live(),
                    ]),

                Grid::make(3)
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label(__('filaforms::admin.form.fields.starts_at.label'))
                            ->helperText(__('filaforms::admin.form.fields.starts_at.help'))
                            ->native(false)
                            ->live()
                            ->suffixAction(
                                Action::make('clear')
                                    ->iconButton()
                                    ->icon('heroicon-o-x-circle')
                                    ->action(fn (Get $get, Set $set): mixed => $set('starts_at', null))
                                    ->visible(fn (Get $get): bool => ! is_null($get('starts_at')))
                            ),
                        DateTimePicker::make('ends_at')
                            ->label(__('filaforms::admin.form.fields.ends_at.label'))
                            ->helperText(__('filaforms::admin.form.fields.ends_at.help'))
                            ->native(false)
                            ->after('starts_at')
                            ->live()
                            ->suffixAction(
                                Action::make('clear')
                                    ->iconButton()
                                    ->icon('heroicon-o-x-circle')
                                    ->action(fn (Get $get, Set $set): mixed => $set('ends_at', null))
                                    ->visible(fn (Get $get): bool => ! is_null($get('ends_at')))
                            ),
                        TextInput::make('max_submissions')
                            ->label(__('filaforms::admin.share_modal.submission_limit.label'))
                            ->helperText(__('filaforms::admin.share_modal.submission_limit.help'))
                            ->numeric()
                            ->default(null)
                            ->minValue(1)
                            ->maxValue(1000)
                            ->live(),
                    ]),

                Textarea::make('form_closed_message')
                    ->label(__('filaforms::admin.share_modal.form_closed_message.label'))
                    ->helperText(__('filaforms::admin.share_modal.form_closed_message.help'))
                    ->maxLength(500)
                    ->placeholder(__('filaforms::public.messages.errors.form_full'))
                    ->rows(2)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => filled($get('max_submissions')) || filled($get('ends_at'))),

                ...$this->arePublicRoutesAvailable() ? [
                    TextInput::make('form_url')
                        ->label(__('filaforms::admin.share_modal.form_url.label'))
                        ->hint(fn (Form $record): HtmlString => new HtmlString(
                            '<a href="'.route('filaforms.public.show', $record->id).'" target="_blank" class="text-primary-600 hover:text-primary-500 font-medium">
                            '.__('filaforms::admin.buttons.open_form').' →
                        </a>'
                        ))
                        ->default(fn (Form $record): string => route('filaforms.public.show', $record->id))
                        ->disabled()
                        ->columnSpanFull()
                        ->dehydrated(false)
                        ->copyable(copyMessage: __('filaforms::admin.share_modal.copied'), copyMessageDuration: 1500)
                        ->visible(fn (Get $get): bool => (bool) $get('active')),
                ] : [],
            ])
            ->modalSubmitActionLabel(__('filaforms::admin.buttons.save_and_close'))
            ->action(function (array $data, Form $record, Page $livewire): void {
                static::saveShareSettings($data, $record);

                $url = $livewire->getResource()::getUrl('view', ['record' => $record]);
                $livewire->redirect($url);
            });
    }
}
