<?php

declare(strict_types=1);

namespace FilaForms\Core\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use FilaForms\Core\FilaFormsServiceProvider;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Tests\Database\Factories\UserFactory;
use FilaForms\Core\Tests\Fixtures\Models\User;
use FilaForms\Core\Tests\Fixtures\Providers\AdminPanelProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Route;
use Illuminate\Translation\TranslationServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Override;
use Postare\BladeMdi\BladeMdiServiceProvider;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;
use Spatie\Sluggable\SluggableServiceProvider;

class TestCase extends BaseTestCase
{
    use WithWorkbench;

    #[Override]
    protected function setUp(): void
    {
        Features::reset();

        parent::setUp();

        Factory::guessFactoryNamesUsing(
            fn (string $modelName): string => match ($modelName) {
                User::class => UserFactory::class,
                default => 'FilaForms\\Core\\Tests\\Database\\Factories\\'.class_basename($modelName).'Factory'
            }
        );

        // Skip user creation for unit tests
        // $this->actingAs(User::factory()->create());
    }

    protected function getPackageProviders($app): array
    {
        $providers = [
            ActionsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeMdiServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            LaravelDataServiceProvider::class,
            SluggableServiceProvider::class,
            TranslationServiceProvider::class,
            AdminPanelProvider::class,
            FilaFormsServiceProvider::class,
        ];

        sort($providers);

        return $providers;
    }

    /**
     * Setup the test environment.
     * Called BEFORE service providers boot - critical for view registration.
     */
    protected function getEnvironmentSetUp($app): void
    {
        // CRITICAL: Register view namespace BEFORE service providers boot
        // Ensures Livewire components can find views when registered
        // in FilaFormsServiceProvider::packageBooted()
        $viewPath = realpath(__DIR__.'/../resources/views');
        if ($viewPath !== false) {
            $app['view']->addNamespace('filaforms', $viewPath);
        }
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);

        // Cache configuration - use file driver to avoid database dependency
        $app['config']->set('cache.default', 'file');

        // Database configuration
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Authentication configuration for testing
        config()->set('auth.providers.users.model', User::class);

        // Filament configuration
        config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // Configure app URL for testing
        config()->set('app.url', 'http://localhost');

        // Session configuration for proper session handling in tests
        config()->set('session.driver', 'array');
        config()->set('session.lifetime', 120);
        config()->set('session.expire_on_close', false);
        config()->set('session.encrypt', false);
        config()->set('session.files', storage_path('framework/sessions'));
        config()->set('session.connection');
        config()->set('session.table', 'sessions');
        config()->set('session.store');
        config()->set('session.lottery', [2, 100]);
        config()->set('session.cookie', 'laravel_session');
        config()->set('session.path', '/');
        config()->set('session.domain');
        config()->set('session.secure', false);
        config()->set('session.http_only', true);
        config()->set('session.same_site', 'lax');

        // Configure locale for translations - critical for translator service
        config()->set('app.locale', 'en');
        config()->set('app.fallback_locale', 'en');
        config()->set('app.available_locales', ['en']);

        // Translation configuration - let Laravel handle service binding
        // TranslationServiceProvider is already registered in getPackageProviders()

        // Add login route for testing
        Route::get('/login', fn (): string => 'login')->name('login');
    }

    protected function defineDatabaseMigrations(): void
    {
        // Load package migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Load test migrations (like users table)
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }

    protected function createTestModelTable(): void
    {
        $this->app['db']->connection()->getSchemaBuilder()->create('test_models', function ($table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }
}
