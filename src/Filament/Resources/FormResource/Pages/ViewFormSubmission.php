<?php

declare(strict_types=1);

namespace FilaForms\Core\Filament\Resources\FormResource\Pages;

use FilaForms\Core\FilaForms;
use FilaForms\Core\Filament\Resources\FormResource;
use FilaForms\Core\Filament\Resources\FormResource\Schemas\SubmissionSchemaBuilder;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

class ViewFormSubmission extends Page
{
    protected static string $resource = FormResource::class;

    protected string $view = 'filaforms::filament.pages.view-form-submission';

    public Form $formRecord;

    public FormSubmission $submissionRecord;

    public function mount(int|string $record, string $submission): void
    {
        $this->formRecord = static::getResource()::resolveRecordRouteBinding($record) ?? abort(404);

        if (Gate::getPolicyFor($this->formRecord)) {
            $this->authorize('view', $this->formRecord);
        }

        $submissionRecord = FilaForms::submissionModel()::query()
            ->where('form_id', $this->formRecord->id)
            ->find($submission);

        if (! $submissionRecord) {
            abort(404);
        }

        $this->submissionRecord = $submissionRecord;
    }

    public function getTitle(): string
    {
        $identifier = $this->submissionRecord->number ?? $this->submissionRecord->id;

        return __('filaforms::admin.submission_view.page_heading', ['number' => $identifier]);
    }

    public function getHeading(): string
    {
        return $this->getTitle();
    }

    public function getBreadcrumbs(): array
    {
        return [
            FormResource::getUrl() => FormResource::getPluralModelLabel(),
            FormResource::getUrl('view', ['record' => $this->formRecord]) => $this->formRecord->name,
            $this->getTitle(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('filaforms::admin.submission_view.back'))
                ->url(FormResource::getUrl('view', ['record' => $this->formRecord]))
                ->icon('heroicon-o-arrow-left')
                ->color('gray'),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->submissionRecord)
            ->columns(12)
            ->components([
                Section::make(__('filaforms::admin.submission_view.section_details'))
                    ->columnSpan(7)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label(__('filaforms::admin.submission_view.submitted_by'))
                            ->default(__('filaforms::admin.submissions.default_user')),

                        TextEntry::make('created_at')
                            ->label(__('filaforms::admin.submission_view.submitted_at'))
                            ->dateTime(),
                    ])
                    ->columns(2),

                Section::make(__('filaforms::admin.submission_view.section_metadata'))
                    ->columnSpan(5)
                    ->schema([
                        TextEntry::make('metadata.referrer')
                            ->label(__('filaforms::admin.submission_view.referrer'))
                            ->copyable()
                            ->placeholder(__('filaforms::admin.submission_view.not_available')),

                        TextEntry::make('metadata.ipAddress')
                            ->label(__('filaforms::admin.submission_view.ip_address'))
                            ->placeholder(__('filaforms::admin.submission_view.not_available')),

                        TextEntry::make('metadata.userAgent')
                            ->label(__('filaforms::admin.submission_view.user_agent'))
                            ->columnSpanFull()
                            ->placeholder(__('filaforms::admin.submission_view.not_available')),
                    ])
                    ->columns(2),

                ...SubmissionSchemaBuilder::buildFieldSchema($this->formRecord),
            ]);
    }
}
