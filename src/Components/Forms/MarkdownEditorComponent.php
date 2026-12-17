<?php

declare(strict_types=1);

namespace FilaForms\Core\Components\Forms;

use FilaForms\Core\Contracts\FormComponentInterface;
use FilaForms\Core\Data\Fields\FormFieldData;
use Filament\Forms\Components\MarkdownEditor;

final readonly class MarkdownEditorComponent implements FormComponentInterface
{
    public function create(FormFieldData $field): MarkdownEditor
    {
        $component = MarkdownEditor::make('custom_fields.'.$field->code);

        if ($field->default !== null && isset($field->default[0])) {
            $component->default($field->default[0]);
        }

        return $component;
    }
}
