<?php

declare(strict_types=1);

namespace FilaForms\Core\Models;

use Carbon\Carbon;
use FilaForms\Core\Data\Submission\SubmissionMetadata;
use FilaForms\Core\Database\Factories\FormSubmissionFactory;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Support\Utils;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User;

/**
 * @property string $id ULID primary key
 * @property string $form_id ULID foreign key
 * @property int|null $number Sequential submission number
 * @property int|string|null $user_id
 * @property string|null $session_fingerprint
 * @property array<string, mixed>|null $data
 * @property SubmissionMetadata|null $metadata
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Form $form
 * @property-read User|null $user
 */
class FormSubmission extends Model
{
    use HasFactory;
    use HasUlids;

    /**
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): FormSubmissionFactory
    {
        return FormSubmissionFactory::new();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        if (! isset($this->table)) {
            $this->setTable(config('filaforms.database.table_names.form_submissions', 'form_submissions'));
        }

        parent::__construct($attributes);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'metadata' => SubmissionMetadata::class,
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(FilaForms::formModel());
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Utils::getUserModel());
    }

    /**
     * Check if this submission is from an anonymous user
     */
    public function isAnonymous(): bool
    {
        return $this->user_id === null;
    }
}
