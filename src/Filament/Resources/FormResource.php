<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources;

use BackedEnum;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FilaForms;
use FilaForms\Core\FilaFormsPlugin;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ListForms;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewForm;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewFormBuilder;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewFormSubmission;
use FilaForms\Core\Filament\Resources\FormResource\RelationManagers\SubmissionsRelationManager;
use FilaForms\Core\Filament\Resources\FormResource\Tables\FormsTable;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Schemas\FormSchema as FilaFormsSchema;
use FilaForms\Core\Support\Features;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class FormResource extends Resource
{
    protected static ?string $model = null;

    public static function getModel(): string
    {
        return FilaForms::formModel();
    }

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = null;

    public static function getSlug(?Panel $panel = null): string
    {
        return FilaFormsPlugin::get()?->getFormsSlug() ?? parent::getSlug($panel);
    }

    public static function getNavigationGroup(): string|null|UnitEnum
    {
        return FilaFormsPlugin::get()?->getNavigationGroup()
            ?? __('filaforms::admin.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('filaforms::admin.navigation.label');
    }

    public static function getPluralLabel(): ?string
    {
        return __('filaforms::admin.navigation.plural_label');
    }

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> Extra pages registered by host applications. */
    public static array $extraPages = [];

    /** @var array<class-string> Extra sub-navigation page classes registered by host applications. */
    public static array $extraSubNavItems = [];

    public static function form(Schema $schema): Schema
    {
        return FilaFormsSchema::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(12)
            ->components([
                Section::make(__('filaforms::admin.infolist.form_details'))
                    ->columnSpan(7)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('filaforms::admin.infolist.form_name')),
                        TextEntry::make('slug')
                            ->copyable()
                            ->copyMessage(__('filaforms::admin.infolist.form_slug_copied')),
                        TextEntry::make('description')
                            ->columnSpanFull()
                            ->placeholder(__('filaforms::admin.infolist.no_description_provided')),
                    ])
                    ->columns(2),

                Section::make(__('filaforms::admin.infolist.availability'))
                    ->columnSpan(5)
                    ->schema([
                        IconEntry::make('active')->label(__('filaforms::admin.infolist.active')),

                        TextEntry::make('starts_at')
                            ->label(__('filaforms::admin.infolist.start_date'))
                            ->dateTime()
                            ->placeholder(__('filaforms::admin.infolist.not_set')),
                        TextEntry::make('ends_at')
                            ->label(__('filaforms::admin.infolist.end_date'))
                            ->dateTime()
                            ->placeholder(__('filaforms::admin.infolist.not_set')),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return FormsTable::configure($table)
            ->recordUrl(fn (Form $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    ReplicateAction::make()
                        ->excludeAttributes(['name', 'slug', 'submissions_count'])
                        ->modalWidth(Width::Medium)
                        ->schema([
                            TextInput::make('name')
                                ->label(__('filaforms::admin.form.fields.name.label'))
                                ->required(),
                        ])
                        ->beforeReplicaSaved(function (Form $replica, array $data): void {
                            $replica->name = $data['name'];
                            $replica->slug = Str::slug($data['name']).'-'.Str::random(6);
                            $replica->active = false;
                        })
                        ->successRedirectUrl(fn (Form $replica): string => static::getUrl('view', ['record' => $replica])),
                    DeleteAction::make(),
                ]),

            ])
            ->groupedBulkActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            SubmissionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        $pages = [
            'index' => ListForms::route('/'),
            'view' => ViewForm::route('/{record}'),
            'build' => ViewFormBuilder::route('/{record}/build'),
        ];

        if (Features::enabled(FilaFormsFeature::SUBMISSION_DETAIL_PAGE)) {
            $pages['view-submission'] = ViewFormSubmission::route('/{record}/submissions/{submission}');
        }

        if (FilaForms::integrationsAvailable()) {
            $manageIntegrations = 'FilaForms\\Integrations\\Filament\\Pages\\ManageIntegrations';
            $pages['integrations'] = $manageIntegrations::route('/{record}/integrate');
        }

        return array_merge($pages, static::$extraPages);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewForm::class,
            ViewFormBuilder::class,
        ];

        if (FilaForms::integrationsAvailable()) {
            $items[] = 'FilaForms\\Integrations\\Filament\\Pages\\ManageIntegrations';
        }

        array_push($items, ...static::$extraSubNavItems);

        return $page->generateNavigationItems($items);
    }
}
