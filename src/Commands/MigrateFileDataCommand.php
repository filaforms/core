<?php

declare(strict_types=1);

namespace FilaForms\Core\Commands;

use FilaForms\Core\FilaForms;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class MigrateFileDataCommand extends Command
{
    protected $signature = 'filaforms:migrate-file-data {--dry-run : Preview changes without writing}';

    protected $description = 'Migrate file upload and signature field values from plain string to structured format';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $submissionModel = FilaForms::submissionModel();
        $formModel = FilaForms::formModel();

        $fileFieldTypes = ['file-upload', 'signature'];

        $total = $submissionModel::count();

        if ($total === 0) {
            $this->components->info('No submissions found.');

            return self::SUCCESS;
        }

        $fileFieldMap = [];

        foreach ($formModel::all() as $form) {
            $codes = [];

            foreach ($form->getFormSchema()->getAllFields() as $field) {
                if (in_array($field->type, $fileFieldTypes, true)) {
                    $codes[] = $field->code;
                }
            }

            if ($codes !== []) {
                $fileFieldMap[$form->id] = $codes;
            }
        }

        if ($fileFieldMap === []) {
            $this->components->info('No forms with file upload or signature fields found.');

            return self::SUCCESS;
        }

        $this->components->info(sprintf('%s %d submissions...', $dryRun ? 'Previewing' : 'Migrating', $total));
        $migrated = 0;
        $skipped = 0;

        $bar = $this->output->createProgressBar($total);

        $submissionModel::query()->chunk(100, function (Collection $submissions) use (&$migrated, &$skipped, $fileFieldMap, $dryRun, $bar): void {
            foreach ($submissions as $submission) {
                $fileCodes = $fileFieldMap[$submission->form_id] ?? [];

                if ($fileCodes === []) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                $data = $submission->data;
                $customFields = $data['custom_fields'] ?? [];
                $changed = false;

                foreach ($fileCodes as $code) {
                    $value = $customFields[$code] ?? null;

                    if (is_string($value) && $value !== '') {
                        $data['custom_fields'][$code] = [
                            'key' => $value,
                            'original_name' => basename($value),
                            'mime_type' => null,
                        ];
                        $changed = true;
                    }
                }

                if ($changed) {
                    if (! $dryRun) {
                        $submission->update(['data' => $data]);
                    }

                    $migrated++;
                } else {
                    $skipped++;
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->components->info(sprintf(
            '%s: %d migrated, %d skipped',
            $dryRun ? 'Dry run complete' : 'Migration complete',
            $migrated,
            $skipped,
        ));

        return self::SUCCESS;
    }
}
