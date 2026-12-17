<?php

declare(strict_types=1);

namespace FilaForms\Core\Models;

use Carbon\Carbon;
use FilaForms\Core\Enums\FormEventType;
use FilaForms\Core\FilaForms;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Form Event Model - Simple Analytics Tracking
 *
 * @property string $id ULID primary key
 * @property string $form_id ULID foreign key
 * @property FormEventType $event
 * @property string $session_fingerprint
 * @property Carbon $created_at
 * @property-read Form $form
 */
#[Fillable([
    'form_id',
    'event',
    'session_fingerprint',
])]
class FormEvent extends Model
{
    use HasUlids;

    public const null UPDATED_AT = null; // Only track creation timestamp

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        if (config('filaforms.database.table_names.form_events')) {
            $this->setTable(config('filaforms.database.table_names.form_events', 'form_events'));
        }
    }

    protected function casts(): array
    {
        return [
            'event' => FormEventType::class,
            'created_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(FilaForms::formModel());
    }

    /**
     * Track a form event
     */
    public static function track(string $formId, FormEventType $event, string $sessionFingerprint): void
    {
        static::create([
            'form_id' => $formId,
            'event' => $event,
            'session_fingerprint' => $sessionFingerprint,
        ]);
    }

    /**
     * Get analytics summary for a form (using unique sessions)
     */
    public static function getFormAnalytics(string $formId): array
    {
        $events = static::where('form_id', $formId)->get();

        // Count unique sessions for each event type
        $views = $events->where('event', FormEventType::VIEW)
            ->pluck('session_fingerprint')
            ->unique()
            ->count();

        $starts = $events->where('event', FormEventType::START)
            ->pluck('session_fingerprint')
            ->unique()
            ->count();

        $submissions = $events->where('event', FormEventType::SUBMIT)
            ->pluck('session_fingerprint')
            ->unique()
            ->count();

        $completionRate = $starts > 0 ? round(($submissions / $starts) * 100, 1) : 0;

        // Calculate average time to complete
        $avgTimeToComplete = self::getAverageCompletionTime($formId);

        return [
            'views' => $views,
            'starts' => $starts,
            'submissions' => $submissions,
            'completion_rate' => $completionRate,
            'avg_time_to_complete' => $avgTimeToComplete,
        ];
    }

    /**
     * Calculate average time from start to submit
     */
    private static function getAverageCompletionTime(string $formId): ?int
    {
        $completedSessions = static::select('session_fingerprint')
            ->where('form_id', $formId)
            ->where('event', FormEventType::SUBMIT)
            ->distinct()
            ->pluck('session_fingerprint');

        if ($completedSessions->isEmpty()) {
            return null;
        }

        $totalTime = 0;
        $validSessions = 0;

        foreach ($completedSessions as $sessionFingerprint) {
            $startTime = static::where('form_id', $formId)
                ->where('session_fingerprint', $sessionFingerprint)
                ->where('event', FormEventType::START)
                ->value('created_at');

            $submitTime = static::where('form_id', $formId)
                ->where('session_fingerprint', $sessionFingerprint)
                ->where('event', FormEventType::SUBMIT)
                ->value('created_at');

            if ($startTime && $submitTime) {
                // Calculate duration: submit time - start time
                $startCarbon = Carbon::parse($startTime);
                $submitCarbon = Carbon::parse($submitTime);
                $duration = $submitCarbon->timestamp - $startCarbon->timestamp;

                if ($duration >= 0) { // Only count positive durations
                    $totalTime += $duration;
                    $validSessions++;
                }
            }
        }

        return $validSessions > 0 ? (int) round($totalTime / $validSessions) : null;
    }

    /**
     * Get daily analytics for a form
     */
    public static function getDailyAnalytics(string $formId, int $days = 30): Collection
    {
        return static::where('form_id', $formId)
            ->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, event, COUNT(*) as count')
            ->groupBy('date', 'event')
            ->orderBy('date')
            ->get()
            ->groupBy('date');
    }

    // Scopes for easy querying
    #[Scope]
    protected function views(Builder $query): Builder
    {
        return $query->where('event', FormEventType::VIEW);
    }

    #[Scope]
    protected function starts(Builder $query): Builder
    {
        return $query->where('event', FormEventType::START);
    }

    #[Scope]
    protected function submissions(Builder $query): Builder
    {
        return $query->where('event', FormEventType::SUBMIT);
    }

    #[Scope]
    protected function forForm(Builder $query, string $formId): Builder
    {
        return $query->where('form_id', $formId);
    }

    #[Scope]
    protected function forSession(Builder $query, string $sessionFingerprint): Builder
    {
        return $query->where('session_fingerprint', $sessionFingerprint);
    }
}
