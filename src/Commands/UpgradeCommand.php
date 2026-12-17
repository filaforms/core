<?php

declare(strict_types=1);

namespace FilaForms\Core\Commands;

use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Support\Features;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeCommand extends Command
{
    protected $signature = 'filaforms:upgrade';

    protected $description = 'Run FilaForms upgrade tasks (backfill submission numbers, etc.)';

    public function handle(): int
    {
        $this->components->info('Running FilaForms upgrade tasks...');

        if (Features::enabled(FilaFormsFeature::SUBMISSION_SEQUENTIAL_NUMBER)) {
            $this->backfillSubmissionNumbers();
        } else {
            $this->components->info('Submission sequential numbers are disabled, skipping backfill.');
        }

        $this->components->info('Upgrade complete.');

        return self::SUCCESS;
    }

    protected function backfillSubmissionNumbers(): void
    {
        $table = config('filaforms.database.table_names.form_submissions', 'form_submissions');

        if (! Schema::hasColumn($table, 'number')) {
            $this->components->warn(sprintf("Column 'number' does not exist on %s. Run migrations first.", $table));

            return;
        }

        $count = DB::table($table)->whereNull('number')->count();

        if ($count === 0) {
            $this->components->info('All submissions already have numbers assigned.');

            return;
        }

        $this->components->task(sprintf('Backfilling %d submission numbers', $count), function () use ($table): void {
            $driver = DB::connection()->getDriverName();

            match ($driver) {
                'sqlite' => DB::statement("
                    UPDATE {$table}
                    SET number = (
                        SELECT COUNT(*)
                        FROM {$table} AS t2
                        WHERE t2.created_at <= {$table}.created_at
                          AND (t2.created_at < {$table}.created_at OR t2.id <= {$table}.id)
                    )
                    WHERE number IS NULL
                "),
                'pgsql' => DB::statement("
                    UPDATE {$table}
                    SET number = sub.row_num
                    FROM (
                        SELECT id, ROW_NUMBER() OVER (ORDER BY created_at, id) AS row_num
                        FROM {$table}
                    ) AS sub
                    WHERE {$table}.id = sub.id AND {$table}.number IS NULL
                "),
                default => DB::statement("
                    UPDATE {$table}
                    INNER JOIN (
                        SELECT id, ROW_NUMBER() OVER (ORDER BY created_at, id) AS row_num
                        FROM {$table}
                    ) AS sub ON {$table}.id = sub.id
                    SET {$table}.number = sub.row_num
                    WHERE {$table}.number IS NULL
                "),
            };
        });
    }
}
