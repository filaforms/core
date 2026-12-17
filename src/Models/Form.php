<?php

declare(strict_types=1);

namespace FilaForms\Core\Models;

use Carbon\Carbon;
use FilaForms\Core\Concerns\HasFormAnalytics;
use FilaForms\Core\Concerns\ManagesFormAccess;
use FilaForms\Core\Concerns\ManagesFormSchema;
use FilaForms\Core\Data\Experience\FormSettingsData;
use FilaForms\Core\Data\Experience\NotificationConfigData;
use FilaForms\Core\Data\Schema\FormSchemaData;
use FilaForms\Core\Database\Factories\FormFactory;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Support\Features;
use FilaForms\Core\Support\Utils;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * ABOUTME: Main form model for storing form configurations
 * ABOUTME: Manages form metadata and submission tracking
 *
 * @property string $id ULID primary key
 * @property int|string $user_id
 * @property int|string|null $tenant_id (when multi-tenancy is enabled)
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property FormSettingsData $settings
 * @property FormSchemaData $form_schema
 * @property NotificationConfigData $notification_config
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, FormSubmission> $submissions
 * @property-read int $submissions_count
 * @property-read Model $user
 * @property-read Model|null $tenant (when multi-tenancy is enabled)
 */
class Form extends Model
{
    use HasFactory;
    use HasFormAnalytics;
    use HasSlug { generateSlugOnCreate as traitGenerateSlugOnCreate; }
    use HasUlids;
    use ManagesFormAccess;
    use ManagesFormSchema;

    /**
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'active' => true,
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): FormFactory
    {
        return FormFactory::new();
    }

    protected function generateSlugOnCreate(): void
    {
        if (Auth::check() && ! isset($this->user_id)) {
            $this->user_id = Auth::id();
        }

        if (Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
            $tenantKeyName = Utils::getTenantKeyName();

            if (! isset($this->{$tenantKeyName})) {
                $tenantId = Utils::getCurrentTenantId();
                if ($tenantId !== null) {
                    $this->{$tenantKeyName} = $tenantId;
                }
            }
        }

        $this->traitGenerateSlugOnCreate();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate()
            ->extraScope(function (Builder $query): void {
                if (isset($this->user_id)) {
                    $query->where('user_id', $this->user_id);
                }

                if (Features::enabled(FilaFormsFeature::MULTI_TENANCY)) {
                    $tenantKeyName = Utils::getTenantKeyName();

                    if (isset($this->{$tenantKeyName})) {
                        $query->where($tenantKeyName, $this->{$tenantKeyName});
                    }
                }
            });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        if (! isset($this->table)) {
            $this->setTable(config('filaforms.database.table_names.forms', 'forms'));
        }

        parent::__construct($attributes);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'settings' => FormSettingsData::class.':default',
            'form_schema' => FormSchemaData::class.':default',
            'notification_config' => NotificationConfigData::class.':default',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Utils::getUserModel());
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FilaForms::submissionModel());
    }

    /**
     * @return HasMany<FormEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(FilaForms::eventModel());
    }

    /**
     * Get form schema
     */
    public function getFormSchema(): FormSchemaData
    {
        return $this->form_schema ?? FormSchemaData::createEmpty();
    }

    /**
     * Update form schema
     */
    public function updateFormSchema(FormSchemaData $schema): bool
    {
        return $this->update(['form_schema' => $schema]);
    }

    /**
     * Clear form schema (remove all sections and fields)
     */
    public function clearFormSchema(): bool
    {
        $emptySchema = FormSchemaData::from([
            'sections' => [],
        ]);

        return $this->updateFormSchema($emptySchema);
    }
}
