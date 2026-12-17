<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\RelationManagers;

use Asmit\ResizedColumn\HasResizableColumn;
use FilaForms\Core\Concerns\HasExpandableText;
use FilaForms\Core\Enums\FilaFormsFeature;
use FilaForms\Core\Filament\Exports\FormSubmissionExporter;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Filament\Resources\FormResource\Actions\ViewFormSubmissionAction;
use FilaForms\Core\Filament\Resources\FormResource\Tables\SubmissionsTable;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Core\Support\Features;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

class SubmissionsRelationManager extends RelationManager
{
    use HasExpandableText;
    use HasResizableColumn;

    protected static string $relationship = 'submissions';

    protected static ?string $recordTitleAttribute = 'id';

    public function table(Table $table): Table
    {
        /** @var Form $form */
        $form = $this->getOwnerRecord();

        $useDetailPage = Features::enabled(FilaFormsFeature::SUBMISSION_DETAIL_PAGE);

        $table = SubmissionsTable::configure($table, $form)
            ->paginationPageOptions([25, 50, 100, 250, 500])
            ->defaultPaginationPageOption(25)
            ->headerActions([
                ExportAction::make()
                    ->exporter(FormSubmissionExporter::class),
            ])
            ->recordActions([
                ActionGroup::make([
                    $this->buildViewAction($form, $useDetailPage),
                    Action::make('copySubmissionId')
                        ->label(__('filaforms::admin.submissions.actions.copy_id'))
                        ->icon('heroicon-o-clipboard-document')
                        ->action(function (Model $record, Component $livewire): void {
                            $livewire->js(sprintf("navigator.clipboard.writeText('%s')", $record->getKey()));
                            Notification::make()
                                ->title(__('filaforms::admin.submissions.actions.copy_id_success'))
                                ->success()
                                ->send();
                        }),
                    DeleteAction::make(),
                ]),
            ])
            ->groupedBulkActions([
                ExportBulkAction::make()
                    ->exporter(FormSubmissionExporter::class),
                DeleteBulkAction::make(),
            ]);

        if ($useDetailPage) {
            $table->recordUrl(fn (FormSubmission $record): string => FormResource::getUrl('view-submission', [
                'record' => $form,
                'submission' => $record,
            ]));
        }

        return $table;
    }

    private function buildViewAction(Form $form, bool $useDetailPage): Action
    {
        if ($useDetailPage) {
            return Action::make('view')
                ->label(__('filament-actions::view.single.label'))
                ->icon('heroicon-m-eye')
                ->url(fn (FormSubmission $record): string => FormResource::getUrl('view-submission', [
                    'record' => $form,
                    'submission' => $record,
                ]));
        }

        return ViewFormSubmissionAction::makeForForm($form);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
