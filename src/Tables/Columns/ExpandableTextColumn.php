<?php

declare(strict_types=1);

namespace FilaForms\Core\Tables\Columns;

use Filament\Support\Components\Contracts\HasEmbeddedView;
use Filament\Tables\Columns\Column;

class ExpandableTextColumn extends Column implements HasEmbeddedView
{
    protected ?string $dataPath = null;

    public function dataPath(string $path): static
    {
        $this->dataPath = $path;

        return $this;
    }

    public function getDataPath(): ?string
    {
        return $this->dataPath;
    }

    public function toEmbeddedHtml(): string
    {
        $rawState = $this->getState();

        $text = match (true) {
            is_null($rawState) => '',
            is_bool($rawState) => $rawState ? (string) __('filaforms::admin.common.yes') : (string) __('filaforms::admin.common.no'),
            is_array($rawState) && isset($rawState['key']) => $rawState['original_name'] ?? basename($rawState['key']),
            is_array($rawState) => implode(', ', array_filter(array_map(
                fn (mixed $v): string => is_scalar($v) ? (string) $v : '',
                $rawState
            ))),
            default => strip_tags((string) $rawState),
        };

        if ($text === '') {
            return '<span></span>';
        }

        $maxLength = 24;
        $needsTruncation = mb_strlen($text) > $maxLength;
        $displayText = $needsTruncation
            ? mb_substr($text, 0, $maxLength).'...'
            : $text;

        $escapedDisplay = e($displayText);

        if (! $needsTruncation) {
            return sprintf('<span class="block truncate">%s</span>', $escapedDisplay);
        }

        $recordKey = e($this->getRecord()->getKey());
        $field = e($this->dataPath ?? $this->getName());

        return sprintf('<span class="block cursor-pointer truncate" role="button" tabindex="0" data-record-id="%s" data-field="%s" data-empty-label="%s">%s</span>', $recordKey, $field, e((string) __('filaforms::admin.common.empty')), $escapedDisplay);
    }
}
