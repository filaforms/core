<?php

declare(strict_types=1);

namespace FilaForms\Core\Concerns;

use FilaForms\Core\FilaForms;

/**
 * Form analytics functionality
 * Handles analytics data retrieval and form performance metrics
 */
trait HasFormAnalytics
{
    /**
     * Get analytics summary for this form
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(): array
    {
        $eventModel = FilaForms::eventModel();

        return $eventModel::getFormAnalytics($this->id);
    }
}
