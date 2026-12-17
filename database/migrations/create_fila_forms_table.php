<?php

declare(strict_types=1);

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\Utils;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create forms table
        Schema::create(config('filaforms.database.table_names.forms', 'forms'), function (Blueprint $table): void {
            $uniqueColumns = ['user_id', 'slug'];

            // Use ULID as primary key
            $table->ulid('id')->primary();

            // User/Admin relationship - nullable (multi-tenant: admin guard vs tenant users)
            $this->addUserForeignKey($table);

            if (Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
                $this->addTenantForeignKey($table);
                $uniqueColumns[] = Utils::getTenantKeyName();
            }

            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->boolean('active');

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            $table->json('settings')->nullable();
            $table->json('notification_config')->nullable();

            $table->json('form_schema')->nullable();

            $table->timestamps();

            // Unique constraint: user_id + slug (+ tenant_id if multi-tenant)
            $table->unique($uniqueColumns);

            // Add indexes for querying
            $table->index(['user_id', 'slug']);
            $table->index(['user_id', 'active']);

            if (Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
                $table->index([Utils::getTenantKeyName(), 'active'], 'forms_tenant_active_idx');
            } else {
                $table->index(['active'], 'forms_active_idx');
            }
        });

        // Create form_submissions table
        Schema::create(config('filaforms.database.table_names.form_submissions', 'form_submissions'), function (Blueprint $table): void {
            // Use ULID as primary key
            $table->ulid('id')->primary();

            // Foreign key to forms table with ULID
            $table->foreignUlid('form_id')
                ->constrained(config('filaforms.database.table_names.forms', 'forms'))
                ->cascadeOnDelete();

            // User tracking
            $this->addUserForeignKey($table);

            // Privacy-compliant anonymous user tracking
            $table->string('session_fingerprint', 64)->nullable()->index();

            $table->unsignedBigInteger('number')->nullable()->unique();

            // Submission data stored as JSON
            $table->json('data')->nullable(); // All submission field values
            $table->json('metadata')->nullable(); // Submission metadata (utm, referrer, IP, user agent, etc.)

            $table->timestamps();

            $table->index(['form_id', 'created_at']);
            $table->index(['form_id', 'user_id']);
            $table->index(['form_id', 'session_fingerprint']);
        });

        // Create form_events table for analytics tracking
        if (Features::enabled(FilaFormsFeature::ANALYTICS)) {
            Schema::create(config('filaforms.database.table_names.form_events', 'form_events'), function (Blueprint $table): void {
                // Use ULID as primary key
                $table->ulid('id')->primary();

                // Foreign key to forms table with ULID
                $table->foreignUlid('form_id')
                    ->constrained(config('filaforms.database.table_names.forms', 'forms'))
                    ->cascadeOnDelete();

                // Event type as string for PHP enum
                $table->string('event')->index(); // 'view', 'start', 'submit'

                // Session tracking for completion rate calculation
                $table->string('session_fingerprint', 64)->index();

                // Time tracking for completion analysis
                $table->timestamp('created_at')->useCurrent();

                // Indexes for performance
                $table->index(['form_id', 'event']);
                $table->index(['form_id', 'session_fingerprint']);
                $table->index(['form_id', 'created_at']);
                $table->index(['session_fingerprint', 'event']);
            });
        }
    }

    /**
     * The column type follows the application's user model key, so apps keyed by
     * UUID or ULID get a matching foreign key instead of an unsigned big integer.
     */
    private function addUserForeignKey(Blueprint $table): void
    {
        $userModel = Utils::getUserModel();

        if (! class_exists($userModel)) {
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            return;
        }

        $user = new $userModel;

        $table->foreignIdFor($user, 'user_id')
            ->nullable()
            ->constrained(table: $user->getTable())
            ->nullOnDelete();
    }

    private function addTenantForeignKey(Blueprint $table): void
    {
        $tenantKeyName = Utils::getTenantKeyName();
        $tenantModel = Utils::getTenantModel();

        if ($tenantModel === null || ! class_exists($tenantModel)) {
            $table->foreignId($tenantKeyName)->nullable()->index();

            return;
        }

        $table->foreignIdFor(new $tenantModel, $tenantKeyName)->nullable()->index();
    }

    public function down(): void
    {
        if (Features::enabled(FilaFormsFeature::ANALYTICS)) {
            Schema::dropIfExists(config('filaforms.database.table_names.form_events', 'form_events'));
        }
        Schema::dropIfExists(config('filaforms.database.table_names.form_submissions', 'form_submissions'));
        Schema::dropIfExists(config('filaforms.database.table_names.forms', 'forms'));
    }
};
