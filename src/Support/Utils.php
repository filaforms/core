<?php

declare(strict_types=1);

namespace FilaForms\Core\Support;

use FilaForms\Core\Enums\FormSectionType;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

final readonly class Utils
{
    public static function getFormsTableName(): string
    {
        return config('filaforms.database.table_names.forms', 'forms');
    }

    public static function getTenantKeyName(): string
    {
        return config('filaforms.database.column_names.tenant_foreign_key', 'tenant_id');
    }

    /**
     * @return class-string<Model>
     */
    public static function getUserModel(): string
    {
        return config('auth.providers.users.model') ?? 'App\\Models\\User';
    }

    /**
     * @return class-string<Model>|null
     */
    public static function getTenantModel(): ?string
    {
        return config('filaforms.database.tenant_model');
    }

    /**
     * Get the honeypot field name from configuration
     */
    public static function getHoneypotFieldName(): string
    {
        return config('filaforms.security.honeypot.field_name', 'website');
    }

    /**
     * Check if honeypot protection is enabled
     */
    public static function isHoneypotEnabled(): bool
    {
        return config('filaforms.security.honeypot.enabled', true);
    }

    /**
     * Get the route prefix
     */
    public static function getRoutePrefix(): string
    {
        return config('filaforms.routes.prefix', 'filaforms');
    }

    /**
     * Get route middleware
     */
    public static function getRouteMiddleware(): array
    {
        return config('filaforms.routes.middleware', ['web']);
    }

    /**
     * Get route domain
     */
    public static function getRouteDomain(): ?string
    {
        return config('filaforms.routes.domain');
    }

    /**
     * Check if routes are enabled
     */
    public static function areRoutesEnabled(): bool
    {
        return config('filaforms.routes.enabled', true);
    }

    public static function getSectionType(): FormSectionType
    {
        return FormSectionType::tryFrom(config('filaforms.forms.section_type', 'section'))
            ?? FormSectionType::SECTION;
    }

    /**
     * Get current tenant ID from Filament context
     */
    public static function formatToPlaceholder(string $format): string
    {
        return strtr($format, [
            'Y' => 'YYYY', 'y' => 'YY',
            'm' => 'MM', 'n' => 'M',
            'd' => 'DD', 'j' => 'D',
            'H' => 'HH', 'G' => 'H',
            'h' => 'hh', 'g' => 'h',
            'i' => 'mm', 's' => 'ss',
            'A' => 'AM/PM', 'a' => 'am/pm',
        ]);
    }

    public static function getCurrentTenantId(): int|string|null
    {
        if (! class_exists(Filament::class)) {
            return null;
        }

        $tenant = Filament::getTenant();
        if ($tenant === null) {
            return null;
        }

        return $tenant->getKey();
    }
}
