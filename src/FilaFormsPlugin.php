<?php

declare(strict_types=1);

namespace FilaForms\Core;

use Closure;
use Exception;
use FilaForms\Core\Concerns\HasNavigation;
use FilaForms\Core\Contracts\PostSubmitActionHandler;
use FilaForms\Core\Enums\PostSubmitAction;
use FilaForms\Core\Filament\Pages\ListTemplates;
use FilaForms\Core\Filament\Pages\ViewTemplate;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Models\Form;
use Filament\Contracts\Plugin;
use Filament\Panel;

class FilaFormsPlugin implements Plugin
{
    use HasNavigation;

    /** @var array<string, PostSubmitActionHandler> */
    private array $postSubmitActions = [];

    private string $defaultPostSubmitAction = PostSubmitAction::ShowMessage->value;

    /** @var array<int, class-string> */
    private array $customFieldTypes = [];

    /** @var array<int, string> */
    private array $allowedFieldTypes = [];

    private bool $restrictFieldTypes = false;

    private ?Closure $formsTableConfigurator = null;

    private ?Closure $submissionsTableConfigurator = null;

    private ?Closure $formUrlResolver = null;

    private ?Closure $dateFormatResolver = null;

    private ?Closure $dateTimeFormatResolver = null;

    public function formUrlUsing(Closure $callback): static
    {
        $this->formUrlResolver = $callback;

        return $this;
    }

    public function getFormUrl(Form $form, array $query = []): ?string
    {
        if ($this->formUrlResolver instanceof Closure) {
            return ($this->formUrlResolver)($form, $query);
        }

        try {
            $url = FormResource::getUrl('view', ['record' => $form]);

            if ($query !== []) {
                $url .= '?'.http_build_query($query);
            }

            return $url;
        } catch (Exception) {
            return null;
        }
    }

    public function dateFormatUsing(Closure $callback): static
    {
        $this->dateFormatResolver = $callback;

        return $this;
    }

    public function getDateFormat(): string
    {
        if ($this->dateFormatResolver instanceof Closure) {
            return ($this->dateFormatResolver)();
        }

        return config('filaforms.formats.date') ?? 'Y-m-d';
    }

    public function dateTimeFormatUsing(Closure $callback): static
    {
        $this->dateTimeFormatResolver = $callback;

        return $this;
    }

    public function getDateTimeFormat(): string
    {
        if ($this->dateTimeFormatResolver instanceof Closure) {
            return ($this->dateTimeFormatResolver)();
        }

        return config('filaforms.formats.datetime') ?? 'Y-m-d H:i:s';
    }

    public function getId(): string
    {
        return 'filaforms-plugin';
    }

    public function register(Panel $panel): void
    {
        /** @var array<int, class-string> $pages */
        $pages = [
            ListTemplates::class,
            ViewTemplate::class,
        ];

        $connectionsPage = 'FilaForms\\Integrations\\Filament\\Pages\\ManageConnections';

        if (FilaForms::integrationsAvailable() && class_exists($connectionsPage)) {
            $pages[] = $connectionsPage;
        }

        $panel
            ->discoverClusters(in: 'FilaForms\Core\Filament\Clusters', for: 'FilaForms\Core\Filament\Clusters')
            ->resources([
                FormResource::class,
            ])
            ->pages($pages);
    }

    public function boot(Panel $panel): void
    {
        // Field type registration is now handled internally by FilaForms
        // through the FieldTypeManager service
    }

    /**
     * Register additional field types specific to FilaForms
     *
     * @param  array<int, class-string>  $fieldTypes
     */
    public function registerFieldTypes(array $fieldTypes): static
    {
        $this->customFieldTypes = array_values(array_unique(
            array_merge($this->customFieldTypes, $fieldTypes)
        ));

        return $this;
    }

    /**
     * Get custom field types registered for FilaForms
     *
     * @return array<int, class-string>
     */
    public function getCustomFieldTypes(): array
    {
        return $this->customFieldTypes;
    }

    /**
     * Restrict which field types are available in FilaForms
     *
     * @param  array<int, string>  $allowedTypes
     */
    public function onlyFieldTypes(array $allowedTypes): static
    {
        $this->allowedFieldTypes = $allowedTypes;
        $this->restrictFieldTypes = true;

        return $this;
    }

    /**
     * Check if field type is allowed in FilaForms
     */
    public function isFieldTypeAllowed(string $fieldType): bool
    {
        if (! $this->restrictFieldTypes) {
            return true;
        }

        return in_array($fieldType, $this->allowedFieldTypes);
    }

    public function defaultPostSubmitAction(PostSubmitAction|string $action): static
    {
        $this->defaultPostSubmitAction = $action instanceof PostSubmitAction ? $action->value : $action;

        return $this;
    }

    public function getDefaultPostSubmitAction(): string
    {
        return $this->defaultPostSubmitAction;
    }

    public function registerPostSubmitAction(PostSubmitActionHandler $handler): static
    {
        $this->postSubmitActions[$handler->key()] = $handler;

        return $this;
    }

    /** @return array<string, PostSubmitActionHandler> */
    public function getPostSubmitActions(): array
    {
        return $this->postSubmitActions;
    }

    public function configureFormsTable(Closure $callback): static
    {
        $this->formsTableConfigurator = $callback;

        return $this;
    }

    public function configureSubmissionsTable(Closure $callback): static
    {
        $this->submissionsTableConfigurator = $callback;

        return $this;
    }

    public function getFormsTableConfigurator(): ?Closure
    {
        return $this->formsTableConfigurator;
    }

    public function getSubmissionsTableConfigurator(): ?Closure
    {
        return $this->submissionsTableConfigurator;
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): ?static
    {
        return app(static::class);
    }
}
