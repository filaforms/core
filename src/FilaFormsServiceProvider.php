<?php

declare(strict_types=1);

namespace FilaForms\Core;

use FilaForms\Core\Commands\MigrateFileDataCommand;
use FilaForms\Core\Commands\UpgradeCommand;
use FilaForms\Core\Contracts\UserNotificationResolver;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Events\FormSubmitted;
use FilaForms\Core\Filament\Resources\FormResource\Pages\ViewForm;
use FilaForms\Core\Listeners\SendFormNotifications;
use FilaForms\Core\Livewire\FormBuilder;
use FilaForms\Core\Livewire\FormRenderer;
use FilaForms\Core\Livewire\LiveFormPreview;
use FilaForms\Core\Livewire\ManageFormSection;
use FilaForms\Core\Livewire\TemplatePreview;
use FilaForms\Core\Livewire\TemplatesList;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Services\DefaultUserNotificationResolver;
use FilaForms\Core\Services\FieldTypeManager;
use FilaForms\Core\Support\Features;
use Filament\Facades\Filament;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * ABOUTME: Package service provider registering all FilaForms services
 * ABOUTME: Configures routes, views, migrations and Livewire components
 */
class FilaFormsServiceProvider extends PackageServiceProvider
{
    public static string $name = 'filaforms';

    public static string $viewNamespace = 'filaforms';

    public function bootingPackage(): void
    {
        $this->app->singleton(FilaForms::class);

        if (Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
            foreach (Filament::getPanels() as $panel) {
                $tenantModel = $panel->getTenantModel();
                if ($tenantModel !== null) {
                    $tenantOwnershipRelationshipName = $panel->getTenantOwnershipRelationshipName();
                    $tenantForeignKey = config('filaforms.database.column_names.tenant_foreign_key');
                    Form::resolveRelationUsing($tenantOwnershipRelationshipName, fn (Form $form) => $form->belongsTo($tenantModel, $tenantForeignKey));
                }
            }
        }

        if (FilaForms::integrationsAvailable()) {
            Form::resolveRelationUsing('integrations', fn (Form $form) => $form->hasMany('FilaForms\\Integrations\\Models\\FormIntegration')); // @phpstan-ignore argument.type
        }
    }

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations();
            });

        $configFileName = $package->shortName();

        if (file_exists($package->basePath(sprintf('/../config/%s.php', $configFileName)))) {
            $package->hasConfigFile();
        }

        if (file_exists($package->basePath('/../database/migrations'))) {
            $package->hasMigrations($this->getMigrations());

            if ($this->canAutoLoadMigrations()) {
                $package->runsMigrations();
            }
        }

        if (file_exists($package->basePath('/../routes/web.php'))) {
            $package->hasRoutes('web');
        }

        if (file_exists($package->basePath('/../resources/views'))) {
            $package->hasViews(static::$viewNamespace);
        }

        if (file_exists($package->basePath('/../resources/lang'))) {
            $package->hasTranslations();
        }
    }

    public function packageRegistered(): void
    {
        // Register core services
        $this->app->singleton(FilaForms::class);
        $this->app->singleton(FilaFormsPlugin::class);
        // Scoped = fresh instance per request (Octane-safe with once() caching)
        $this->app->scoped(FieldTypeManager::class);

        // Register user notification resolver with default implementation
        $this->app->bind(UserNotificationResolver::class, DefaultUserNotificationResolver::class);
    }

    public function packageBooted(): void
    {
        // Load translations manually to ensure they're available
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filaforms');

        // Asset Registration
        FilamentAsset::register(
            $this->getAssets(),
            $this->getAssetPackageName() ?? 'filaforms/core'
        );

        FilamentAsset::registerScriptData(
            $this->getScriptData(),
            $this->getAssetPackageName()
        );

        // Load expandable text JS only on FormResource pages
        FilamentView::registerRenderHook(
            PanelsRenderHook::SCRIPTS_AFTER,
            fn (): string => '<script src="'.FilamentAsset::getScriptSrc('filaforms-plugin', 'filaforms/core').'"></script>',
            scopes: ViewForm::class,
        );

        // Icon Registration
        FilamentIcon::register($this->getIcons());

        // Livewire Component Registration
        $this->registerLivewireComponents();

        // Event Listener Registration
        $this->registerEventListeners();
    }

    protected function getAssetPackageName(): ?string
    {
        return 'filaforms/core';
    }

    /**
     * @return array<Asset>
     */
    protected function getAssets(): array
    {
        return [
            Css::make('filaforms-plugin', __DIR__.'/../resources/dist/filaforms.css')->loadedOnRequest(),
            Js::make('filaforms-plugin', __DIR__.'/../resources/dist/filaforms.js')->loadedOnRequest(),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            MigrateFileDataCommand::class,
            UpgradeCommand::class,
        ];
    }

    /**
     * @return array<string>
     */
    protected function getIcons(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getScriptData(): array
    {
        return [];
    }

    /**
     * Migration filenames (without timestamps). We follow the Spatie pattern of
     * a single consolidated migration per package: schema additions go directly
     * into create_fila_forms_table.php rather than separate update_* migrations.
     * If a second migration is ever needed (e.g. for a major version), names
     * must sort alphabetically into dependency order since the package files
     * are not timestamp-prefixed.
     *
     * @return array<string>
     */
    protected function getMigrations(): array
    {
        return [
            'create_fila_forms_table',
        ];
    }

    /**
     * Auto-load is only safe when none of our migrations have been published
     * already. If a user previously ran vendor:publish + migrate, their
     * migrations table has timestamped copies; auto-loading the package
     * versions in addition would crash with "table already exists".
     *
     * Limitation: this only inspects the conventional database/migrations
     * directory. Apps that route migrations through Migrator::path() to a
     * non-default location must publish via filaforms:install (or set
     * runsMigrations() in their own service provider) — we cannot reliably
     * detect those paths at configurePackage time.
     */
    protected function canAutoLoadMigrations(): bool
    {
        if (! function_exists('database_path')) {
            // Fail closed: in a non-Laravel context we cannot detect published
            // copies, and accidentally auto-loading is the riskier branch.
            return false;
        }

        $migrationsPath = database_path('migrations');

        foreach ($this->getMigrations() as $migrationName) {
            $patterns = [
                $migrationsPath.'/*_'.$migrationName.'.php',
                $migrationsPath.'/'.$migrationName.'.php',
            ];

            foreach ($patterns as $pattern) {
                if ($this->hasPublishedMigration($pattern)) {
                    return false;
                }
            }
        }

        return true;
    }

    protected function hasPublishedMigration(string $pattern): bool
    {
        $matches = glob($pattern);

        return is_array($matches) && $matches !== [];
    }

    protected function registerLivewireComponents(): void
    {
        // Register filaforms namespace for component discovery
        // This allows Livewire to resolve 'filaforms::component-name' by mapping
        // the namespace to our Livewire component classes
        Livewire::addNamespace(
            namespace: 'filaforms',
            classNamespace: 'FilaForms\\Core\\Livewire',
            viewPath: __DIR__.'/../resources/views/livewire'
        );

        Livewire::component('filaforms::form-builder', FormBuilder::class);
        Livewire::component('filaforms::manage-form-section', ManageFormSection::class);
        Livewire::component('filaforms::live-form-preview', LiveFormPreview::class);
        Livewire::component('filaforms::template-preview', TemplatePreview::class);
        Livewire::component('filaforms::templates-list', TemplatesList::class);
        Livewire::component('filaforms::form-renderer', FormRenderer::class);
    }

    protected function registerEventListeners(): void
    {
        Event::listen(FormSubmitted::class, SendFormNotifications::class);
    }
}
