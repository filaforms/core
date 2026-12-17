<?php

declare(strict_types=1);

namespace FilaForms\Core\Schemas;

use Closure;
use FilaForms\Core\Contracts\UserNotificationResolver;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Enums\FormLayout;
use FilaForms\Core\Enums\NotificationChannel;
use FilaForms\Core\Enums\PostSubmitAction;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Forms\Components\CopyableTagsInput;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\Utils;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class FormSchema
{
    private static function hasNotificationFeatures(): bool
    {
        if (Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN)) {
            return true;
        }

        if (Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE)) {
            return true;
        }

        return Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP);
    }

    private static function isAdminEmailNotificationEnabled(): Closure
    {
        return fn (Get $get): bool => Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN) &&
                                   $get('notification_config.enabled') &&
                                   in_array(NotificationChannel::EMAIL->value, $get('notification_config.channels') ?? []);
    }

    private static function isAutoResponseFeatureEnabled(): bool
    {
        return Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_AUTO_RESPONSE);
    }

    private static function resolver(): UserNotificationResolver
    {
        return app(UserNotificationResolver::class);
    }

    public static function searchUsers(): Closure
    {
        return fn (string $search): array => self::resolver()->searchUsers($search, 50);
    }

    public static function getUserLabel(): Closure
    {
        return fn (int|string $value): ?string => self::resolver()->getUserLabel($value);
    }

    private static function getUserLabels(): Closure
    {
        return function (array $values): array {
            $resolver = self::resolver();
            $labels = [];

            foreach ($values as $value) {
                /** @var int|string $value */
                $label = $resolver->getUserLabel($value);
                if ($label !== null) {
                    $labels[$value] = $label;
                }
            }

            return $labels;
        };
    }

    private static function getDefaultUsers(): Closure
    {
        return fn (): array => self::resolver()->searchUsers('', 5);
    }

    /**
     * @return Closure(?Model): array<string, string>
     */
    private static function getFormFieldMergeTags(): Closure
    {
        return function (?Model $record = null): array {
            if (! $record instanceof Model || ! method_exists($record, 'getFormSchema')) {
                return [];
            }

            try {
                $allFields = $record->getFormSchema()->getAllFields();
                $tags = [];

                foreach ($allFields as $field) {
                    if ($field->active) {
                        $tags[$field->code] = Str::limit($field->label, 30);
                    }
                }

                return $tags;
            } catch (Throwable) {
                return [];
            }
        };
    }

    private static function emailArrayValidationRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value)) {
                return;
            }

            foreach ($value as $email) {
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $fail(sprintf(__('filaforms::admin.form_schema.validation.invalid_email'), $email));
                }
            }
        };
    }

    private static function getEmailFieldOptions(): Closure
    {
        return function (?Model $record = null): array {
            if (! $record instanceof Model || ! method_exists($record, 'getFormSchema')) {
                return ['no_fields' => __('filaforms::admin.form_schema.email_field_options.save_first')];
            }

            try {
                $allFields = $record->getFormSchema()->getAllFields();
                $emailFields = [];
                foreach ($allFields as $field) {
                    if ($field->active && $field->type == 'email') {
                        $emailFields[$field->code] = $field->label;
                    }
                }

                return $emailFields === []
                    ? ['no_fields' => __('filaforms::admin.form_schema.email_field_options.no_fields')]
                    : $emailFields;
            } catch (Throwable $throwable) {
                report($throwable);

                return ['no_fields' => __('filaforms::admin.form_schema.email_field_options.unable_load')];
            }
        };
    }

    /**
     * @return array<int, Component>
     */
    private static function buildUserFeedbackSchema(): array
    {
        $postSubmitOptions = collect(PostSubmitAction::cases())
            ->mapWithKeys(fn (PostSubmitAction $action): array => [$action->value => $action->getLabel()])
            ->toArray();

        $plugin = FilaFormsPlugin::get();
        $registeredActions = $plugin?->getPostSubmitActions() ?? [];

        foreach ($registeredActions as $handler) {
            $postSubmitOptions[$handler->key()] = $handler->label();
        }

        $schema = [
            Select::make('settings.experience.post_submit_action')
                ->label(__('filaforms::admin.form.fields.post_submit_action.label'))
                ->options($postSubmitOptions)
                ->default($plugin?->getDefaultPostSubmitAction() ?? PostSubmitAction::ShowMessage->value)
                ->selectablePlaceholder(false)
                ->required()
                ->live()
                ->helperText(__('filaforms::admin.form.fields.post_submit_action.help')),

            RichEditor::make('settings.experience.success_message')
                ->label(__('filaforms::admin.form.fields.success_message.label'))
                ->columnSpanFull()
                ->maxLength(2000)
                ->placeholder(__('filaforms::admin.form.fields.success_message.placeholder'))
                ->visible(fn (Get $get): bool => $get('settings.experience.post_submit_action') === PostSubmitAction::ShowMessage->value)
                ->toolbarButtons([
                    ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                    ['h1', 'h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd'],
                    ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                ]),

            TextInput::make('settings.experience.redirect_url')
                ->label(__('filaforms::admin.form_schema.redirect_url.label'))
                ->columnSpanFull()
                ->url()
                ->required()
                ->maxLength(500)
                ->placeholder(__('filaforms::admin.form_schema.redirect_url.placeholder'))
                ->helperText(__('filaforms::admin.form_schema.redirect_url.help'))
                ->suffixAction(
                    Action::make('openRedirectUrl')
                        ->iconButton()
                        ->icon(Heroicon::GlobeAlt)
                        ->url(fn (?string $state): ?string => filter_var($state ?? '', FILTER_VALIDATE_URL) ? $state : null)
                        ->openUrlInNewTab()
                        ->visible(fn (?string $state): bool => (bool) filter_var($state ?? '', FILTER_VALIDATE_URL))
                )
                ->visible(fn (Get $get): bool => $get('settings.experience.post_submit_action') === PostSubmitAction::Redirect->value),
        ];

        foreach ($registeredActions as $handler) {
            $schema[] = Group::make($handler->formSchema())
                ->visible(fn (Get $get): bool => $get('settings.experience.post_submit_action') === $handler->key());
        }

        return $schema;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('form_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('filaforms::admin.form.tabs.setup'))
                            ->icon('heroicon-o-cog-6-tooth')
                            ->schema([
                                Fieldset::make(__('filaforms::admin.form.fieldsets.form_details'))
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('filaforms::admin.form.fields.name.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.name.placeholder'))
                                            ->required()
                                            ->maxLength(255)
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(
                                                fn (mixed $state, Set $set): mixed => $set('slug', str($state)->slug()->toString())
                                            )
                                            ->columnSpan(fn (): int => Utils::areRoutesEnabled() ? 1 : 2),
                                        TextInput::make('slug')
                                            ->label(__('filaforms::admin.form.fields.slug.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.slug.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.slug.help'))
                                            ->visible(fn (): bool => Utils::areRoutesEnabled())
                                            ->required(fn (): bool => Utils::areRoutesEnabled())
                                            ->maxLength(255)
                                            ->unique(
                                                table: Utils::getFormsTableName(),
                                                column: 'slug',
                                                ignoreRecord: true,
                                                modifyRuleUsing: function (mixed $rule): mixed {
                                                    // If multi-tenancy is enabled, Filament handles tenant scoping
                                                    // Otherwise, slug is unique per user
                                                    if (! Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
                                                        return $rule->where('user_id', auth()->id());
                                                    }

                                                    // With multi-tenancy, Filament's automatic scoping will handle it
                                                    return $rule;
                                                }
                                            )
                                            ->rules(['alpha_dash']),
                                        Textarea::make('description')
                                            ->label(__('filaforms::admin.form.fields.description.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.description.placeholder'))
                                            ->rows(2)
                                            ->columnSpanFull(),
                                    ])
                                    ->columnSpanFull()
                                    ->columns(2),
                            ]),

                        Tab::make(__('filaforms::admin.form.tabs.experience'))
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Fieldset::make(__('filaforms::admin.form.fieldsets.display_interaction'))
                                    ->columnSpanFull()
                                    ->schema([
                                        Select::make('settings.experience.display_mode')
                                            ->label(__('filaforms::admin.form.fields.display_mode.label'))
                                            ->options(DisplayMode::class)
                                            ->default(DisplayMode::SIMPLE)
                                            ->selectablePlaceholder(false)
                                            ->required()
                                            ->live()
                                            ->columnSpan('1/2')
                                            ->helperText(__('filaforms::admin.form.fields.display_mode.help')),

                                        Select::make('settings.experience.form_layout')
                                            ->label(__('filaforms::admin.form.fields.form_layout.label'))
                                            ->options(FormLayout::class)
                                            ->default(FormLayout::Stacked)
                                            ->selectablePlaceholder(false)
                                            ->required()
                                            ->helperText(__('filaforms::admin.form.fields.form_layout.help')),

                                        TextInput::make('settings.experience.submit_button_text')
                                            ->label(__('filaforms::admin.form.fields.submit_button_text.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.submit_button_text.placeholder'))
                                            ->maxLength(100)
                                            ->helperText(__('filaforms::admin.form.fields.submit_button_text.help')),
                                    ])
                                    ->columns(2),

                                Fieldset::make(__('filaforms::admin.form.fieldsets.user_feedback'))
                                    ->columnSpanFull()
                                    ->schema(self::buildUserFeedbackSchema()),
                            ]),

                        Tab::make(__('filaforms::admin.form.tabs.notifications'))
                            ->icon('heroicon-o-bell')
                            ->visible(fn (): bool => self::hasNotificationFeatures())
                            ->schema([
                                Fieldset::make(__('filaforms::admin.form.fieldsets.notification_settings'))
                                    ->columnSpanFull()
                                    ->schema([
                                        Toggle::make('notification_config.enabled')
                                            ->label(__('filaforms::admin.form.fields.enable_notifications.label'))
                                            ->helperText(__('filaforms::admin.form.fields.enable_notifications.help'))
                                            ->default(false)
                                            ->inline(false)
                                            ->live(),
                                        Select::make('notification_config.channels')
                                            ->label(__('filaforms::admin.form_schema.notification_channels.label'))
                                            ->options(function (): array {
                                                $options = [];

                                                if (Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP)) {
                                                    $options[NotificationChannel::APP->value] = NotificationChannel::APP->getLabel();
                                                }

                                                if (Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN)) {
                                                    $options[NotificationChannel::EMAIL->value] = NotificationChannel::EMAIL->getLabel();
                                                }

                                                return $options;
                                            })
                                            ->default(function (): array {
                                                $defaults = [];

                                                if (Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP)) {
                                                    $defaults[] = NotificationChannel::APP->value;
                                                }

                                                return $defaults;
                                            })
                                            ->multiple()
                                            ->required(fn (Get $get): bool => $get('notification_config.enabled') === true)
                                            ->visible(fn (Get $get): bool => (bool) $get('notification_config.enabled'))
                                            ->live(),
                                        CopyableTagsInput::make('notification_config.admin_emails')
                                            ->label(__('filaforms::admin.form.fields.notification_emails.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.notification_emails.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.notification_emails.help'))
                                            ->required(fn (Get $get): bool => Features::enabled(FilaFormsFeature::NOTIFICATIONS_EMAIL_ADMIN) &&
                                                $get('notification_config.enabled') &&
                                                in_array(NotificationChannel::EMAIL->value, $get('notification_config.channels') ?? [])
                                            )
                                            ->reactive()
                                            ->rules(['array'])
                                            ->rule(fn (): Closure => self::emailArrayValidationRule())
                                            ->visible(self::isAdminEmailNotificationEnabled())
                                            ->columnSpanFull(),
                                        CopyableTagsInput::make('notification_config.notify_cc')
                                            ->label(__('filaforms::admin.form.fields.notify_cc.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.notify_cc.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.notify_cc.help'))
                                            ->rules(['array'])
                                            ->rule(fn (): Closure => self::emailArrayValidationRule())
                                            ->visible(self::isAdminEmailNotificationEnabled())
                                            ->columnSpan(1),
                                        CopyableTagsInput::make('notification_config.notify_bcc')
                                            ->label(__('filaforms::admin.form.fields.notify_bcc.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.notify_bcc.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.notify_bcc.help'))
                                            ->rules(['array'])
                                            ->rule(fn (): Closure => self::emailArrayValidationRule())
                                            ->visible(self::isAdminEmailNotificationEnabled())
                                            ->columnSpan(1),
                                        Toggle::make('notification_config.custom_admin_subject')
                                            ->label(__('filaforms::admin.form.fields.custom_admin_subject.label'))
                                            ->helperText(__('filaforms::admin.form.fields.custom_admin_subject.help'))
                                            ->default(false)
                                            ->inline(false)
                                            ->live()
                                            ->visible(self::isAdminEmailNotificationEnabled())
                                            ->columnSpanFull(),
                                        TextInput::make('notification_config.admin_subject_template')
                                            ->label(__('filaforms::admin.form.fields.admin_subject_template.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.admin_subject_template.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.admin_subject_template.help'))
                                            ->default(__('filaforms::admin.form.fields.admin_subject_template.default'))
                                            ->maxLength(500)
                                            ->required()
                                            ->visible(fn (Get $get): bool => self::isAdminEmailNotificationEnabled()($get) && $get('notification_config.custom_admin_subject'))
                                            ->columnSpanFull(),
                                        Select::make('notification_config.app_notification_users')
                                            ->label(__('filaforms::admin.form.fields.app_notification_users.label'))
                                            ->multiple()
                                            ->searchable()
                                            ->searchDebounce(300)
                                            ->searchPrompt(__('filaforms::admin.user_search.prompt'))
                                            ->noSearchResultsMessage(__('filaforms::admin.user_search.no_results'))
                                            ->searchingMessage(__('filaforms::admin.user_search.searching'))
                                            ->options(self::getDefaultUsers())
                                            ->getSearchResultsUsing(self::searchUsers())
                                            ->getOptionLabelUsing(self::getUserLabel())
                                            ->getOptionLabelsUsing(self::getUserLabels())
                                            ->helperText(__('filaforms::admin.form.fields.app_notification_users.help'))
                                            ->required(fn (Get $get): bool => Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP) &&
                                                $get('notification_config.enabled') &&
                                                in_array(NotificationChannel::APP->value, $get('notification_config.channels') ?? [])
                                            )
                                            ->visible(fn (Get $get): bool => Features::enabled(FilaFormsFeature::NOTIFICATIONS_IN_APP) &&
                                                $get('notification_config.enabled') &&
                                                in_array(NotificationChannel::APP->value, $get('notification_config.channels') ?? [])
                                            )
                                            ->columnSpan(1),
                                    ])
                                    ->columns(2),

                                Fieldset::make(__('filaforms::admin.form.fieldsets.auto_response'))
                                    ->columnSpanFull()
                                    ->visible(fn (): bool => self::isAutoResponseFeatureEnabled())
                                    ->schema([
                                        Toggle::make('notification_config.send_auto_response')
                                            ->label(__('filaforms::admin.form.fields.send_auto_response.label'))
                                            ->helperText(__('filaforms::admin.form.fields.send_auto_response.help'))
                                            ->default(false)
                                            ->inline(false)
                                            ->live()
                                            ->columnSpanFull(),
                                        Select::make('notification_config.auto_response_email_field')
                                            ->label(__('filaforms::admin.form.fields.auto_response_email_field.label'))
                                            ->helperText(__('filaforms::admin.form.fields.auto_response_email_field.help'))
                                            ->options(self::getEmailFieldOptions())
                                            ->required(function (?Model $record): bool {
                                                $options = self::getEmailFieldOptions()($record);

                                                return ! isset($options['no_fields']);
                                            })
                                            ->disabled(function (?Model $record): bool {
                                                $options = self::getEmailFieldOptions()($record);

                                                return isset($options['no_fields']);
                                            })
                                            ->live()
                                            ->visible(fn (Get $get): bool => (bool) $get('notification_config.send_auto_response'))
                                            ->columnSpan(1),
                                        TextInput::make('notification_config.auto_response_subject')
                                            ->label(__('filaforms::admin.form.fields.auto_response_subject.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.auto_response_subject.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.auto_response_subject.merge_tags_help'))
                                            ->minLength(2)
                                            ->maxLength(500)
                                            ->default((string) __('filaforms::admin.form.fields.auto_response_subject.default'))
                                            ->required()
                                            ->visible(fn (Get $get): bool => (bool) $get('notification_config.send_auto_response'))
                                            ->columnSpan(1),
                                        RichEditor::make('notification_config.auto_response_message')
                                            ->label(__('filaforms::admin.form.fields.auto_response_message.label'))
                                            ->placeholder(__('filaforms::admin.form.fields.auto_response_message.placeholder'))
                                            ->helperText(__('filaforms::admin.form.fields.auto_response_message.merge_tags_help'))
                                            ->minLength(5)
                                            ->maxLength(2000)
                                            ->required()
                                            ->visible(fn (Get $get): bool => (bool) $get('notification_config.send_auto_response'))
                                            ->mergeTags(self::getFormFieldMergeTags())
                                            ->extraInputAttributes(['style' => 'min-height: 12rem'])
                                            ->toolbarButtons([
                                                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                                                ['h1', 'h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd'],
                                                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                                ['mergeTags'],
                                            ])
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ]);
    }
}
