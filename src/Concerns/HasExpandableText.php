<?php

declare(strict_types=1);

namespace FilaForms\Core\Concerns;

use FilaForms\Core\FilaForms;
use Illuminate\Database\Eloquent\Model;

trait HasExpandableText
{
    abstract public function getOwnerRecord(): Model;

    public function getExpandedText(string $recordId, string $field): string
    {
        $record = FilaForms::submissionModel()::query()
            ->where('form_id', $this->getOwnerRecord()->getKey())
            ->find($recordId);

        if (! $record) {
            return '';
        }

        $value = data_get($record->data, $field);

        return match (true) {
            is_null($value) => '',
            is_bool($value) => $value ? (string) __('filaforms::admin.common.yes') : (string) __('filaforms::admin.common.no'),
            is_array($value) && isset($value['key']) => $value['original_name'] ?? basename($value['key']),
            is_array($value) => implode(', ', array_filter(array_map(
                fn ($v): string => is_scalar($v) ? (string) $v : '',
                $value
            ))),
            default => strip_tags((string) $value),
        };
    }
}
