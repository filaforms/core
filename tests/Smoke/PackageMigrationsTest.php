<?php

declare(strict_types=1);

use FilaForms\Core\FilaFormsServiceProvider;
use Spatie\LaravelPackageTools\Package;

beforeEach(function (): void {
    $package = new Package;
    $package->setBasePath(realpath(__DIR__.'/../../src') ?: __DIR__.'/../../src');

    $provider = new FilaFormsServiceProvider($this->app);
    $provider->configurePackage($package);

    $this->package = $package;
});

test('every migration registered with the package exists on disk', function (): void {
    $migrationsPath = realpath(__DIR__.'/../../database/migrations');
    expect($migrationsPath)->not->toBeFalse();

    foreach ($this->package->migrationFileNames as $migrationFileName) {
        $candidatePhp = $migrationsPath.DIRECTORY_SEPARATOR.$migrationFileName.'.php';
        $candidateStub = $candidatePhp.'.stub';

        expect(file_exists($candidatePhp) || file_exists($candidateStub))
            ->toBeTrue(sprintf(
                "Service provider registers migration '%s' but no matching file exists at %s (or .stub). ".
                'Either remove it from getMigrations() or add the file.',
                $migrationFileName,
                $candidatePhp
            ));
    }
});

test('package auto-loads migrations on a fresh install (no published copies present)', function (): void {
    expect($this->package->runsMigrations)->toBeTrue(
        'FilaFormsServiceProvider must auto-load migrations on fresh installs. '.
        'Without this, php artisan migrate is a no-op after composer require, and '.
        'users hit "no such table: forms" on first page load.'
    );
});

test('auto-load is skipped when a published copy of any migration already exists', function (): void {
    // Sandbox: redirect database_path() at runtime to a tmp dir so the test
    // never writes into the workbench's real database/migrations directory.
    $sandbox = sys_get_temp_dir().DIRECTORY_SEPARATOR.'filaforms-test-'.bin2hex(random_bytes(6));
    $sandboxMigrations = $sandbox.DIRECTORY_SEPARATOR.'migrations';
    mkdir($sandboxMigrations, recursive: true);

    $previousPath = $this->app->databasePath();
    $this->app->useDatabasePath($sandbox);

    $simulatedPublished = $sandboxMigrations.DIRECTORY_SEPARATOR.'2024_01_01_000000_create_fila_forms_table.php';
    file_put_contents($simulatedPublished, '<?php // simulated');

    try {
        $package = new Package;
        $package->setBasePath(realpath(__DIR__.'/../../src') ?: __DIR__.'/../../src');

        $provider = new FilaFormsServiceProvider($this->app);
        $provider->configurePackage($package);

        expect($package->runsMigrations)->toBeFalse(
            'Auto-load must be skipped when a user has already published the migrations, '.
            'otherwise running php artisan migrate after upgrading the package would try to '.
            'create the same tables twice and crash with "table already exists".'
        );
    } finally {
        $this->app->useDatabasePath($previousPath);
        @unlink($simulatedPublished);
        @rmdir($sandboxMigrations);
        @rmdir($sandbox);
    }
});

test('auto-load is also skipped when an un-prefixed published copy exists', function (): void {
    // Some users publish migrations to source-tracked unprefixed filenames.
    // The gate must catch those too, not just timestamped variants.
    $sandbox = sys_get_temp_dir().DIRECTORY_SEPARATOR.'filaforms-test-'.bin2hex(random_bytes(6));
    $sandboxMigrations = $sandbox.DIRECTORY_SEPARATOR.'migrations';
    mkdir($sandboxMigrations, recursive: true);

    $previousPath = $this->app->databasePath();
    $this->app->useDatabasePath($sandbox);

    $simulatedPublished = $sandboxMigrations.DIRECTORY_SEPARATOR.'create_fila_forms_table.php';
    file_put_contents($simulatedPublished, '<?php // simulated');

    try {
        $package = new Package;
        $package->setBasePath(realpath(__DIR__.'/../../src') ?: __DIR__.'/../../src');

        $provider = new FilaFormsServiceProvider($this->app);
        $provider->configurePackage($package);

        expect($package->runsMigrations)->toBeFalse(
            'The gate must match un-prefixed filenames as well as timestamped ones.'
        );
    } finally {
        $this->app->useDatabasePath($previousPath);
        @unlink($simulatedPublished);
        @rmdir($sandboxMigrations);
        @rmdir($sandbox);
    }
});
