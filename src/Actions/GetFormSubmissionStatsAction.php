<?php

declare(strict_types=1);

namespace FilaForms\Core\Actions;

use FilaForms\Core\Models\Form;

/**
 * Action for retrieving form submission statistics.
 */
class GetFormSubmissionStatsAction
{
    /**
     * Execute the action to get submission statistics for a form.
     *
     * @return array<string, mixed>
     */
    public function execute(Form $form): array
    {
        $submissions = $form->submissions();

        return [
            'total_count' => $submissions->count(),
            'today_count' => $submissions->whereDate('created_at', today())->count(),
            'this_week_count' => $submissions->whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ])->count(),
            'this_month_count' => $submissions->whereMonth('created_at', now()->month)->count(),
            'average_per_day' => $this->calculateAverageSubmissionsPerDay($form),
            'latest_submission' => $submissions->latest()->first()?->created_at,
        ];
    }

    /**
     * Calculate average submissions per day.
     */
    private function calculateAverageSubmissionsPerDay(Form $form): float
    {
        $submissions = $form->submissions();
        $totalSubmissions = $submissions->count();

        if ($totalSubmissions === 0) {
            return 0;
        }

        $firstSubmission = $submissions->oldest()->first();
        if (! $firstSubmission) {
            return 0;
        }

        $daysSinceFirst = $firstSubmission->created_at->diffInDays(now()) + 1;

        return round($totalSubmissions / $daysSinceFirst, 2);
    }
}
