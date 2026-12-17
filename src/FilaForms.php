<?php

declare(strict_types=1);

namespace FilaForms\Core;

use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormEvent;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Database\Eloquent\Model;

final class FilaForms
{
    /**
     * The form model that should be used by FilaForms.
     */
    public static string $formModel = Form::class;

    /**
     * The form submission model that should be used by FilaForms.
     */
    public static string $submissionModel = FormSubmission::class;

    /**
     * The form event model that should be used by FilaForms.
     */
    public static string $eventModel = FormEvent::class;

    /**
     * Get the name of the form model used by the application.
     *
     * @return class-string<Form>
     */
    public static function formModel(): string
    {
        return self::$formModel;
    }

    /**
     * Get a new instance of the form model.
     */
    public static function newFormModel(): Model
    {
        $model = self::formModel();

        return new $model;
    }

    /**
     * Specify the form model that should be used by FilaForms.
     *
     * @param  class-string<Form>  $model
     */
    public static function useFormModel(string $model): void
    {
        self::$formModel = $model;
    }

    /**
     * Get the name of the form submission model used by the application.
     *
     * @return class-string<FormSubmission>
     */
    public static function submissionModel(): string
    {
        return self::$submissionModel;
    }

    /**
     * Get a new instance of the form submission model.
     */
    public static function newSubmissionModel(): Model
    {
        $model = self::submissionModel();

        return new $model;
    }

    /**
     * Specify the form submission model that should be used by FilaForms.
     *
     * @param  class-string<FormSubmission>  $model
     */
    public static function useSubmissionModel(string $model): void
    {
        self::$submissionModel = $model;
    }

    /**
     * Get the name of the form event model used by the application.
     *
     * @return class-string<FormEvent>
     */
    public static function eventModel(): string
    {
        return self::$eventModel;
    }

    /**
     * Get a new instance of the form event model.
     */
    public static function newEventModel(): Model
    {
        $model = self::eventModel();

        return new $model;
    }

    /**
     * Specify the form event model that should be used by FilaForms.
     *
     * @param  class-string<FormEvent>  $model
     */
    public static function useEventModel(string $model): void
    {
        self::$eventModel = $model;
    }

    /**
     * Check if the filaforms-integrations package is installed.
     */
    public static function integrationsAvailable(): bool
    {
        return class_exists(FormIntegration::class);
    }
}
