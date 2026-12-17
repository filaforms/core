<?php

declare(strict_types=1);

namespace FilaForms\Core\Data\Experience;

use FilaForms\Core\Data\Casts\RichEditorCast;
use FilaForms\Core\Enums\DisplayMode;
use FilaForms\Core\Enums\FormLayout;
use FilaForms\Core\Enums\PostSubmitAction;
use Illuminate\Support\Stringable;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Attributes\Validation\Url;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class FormExperienceData extends Data
{
    public function __construct(
        // Submission behavior
        public bool $onePerPerson = false,
        #[Min(1)]
        public ?int $maxSubmissions = null,

        #[StringType, Max(500)]
        public ?string $formClosedMessage = null,

        // User feedback (supports HTML from rich editor or JSON from RichEditor->json())
        #[WithCast(RichEditorCast::class), StringType, Max(2000)]
        public ?string $successMessage = null,

        #[StringType, Url, Max(500)]
        public ?string $redirectUrl = null,

        public string $postSubmitAction = PostSubmitAction::ShowMessage->value,

        #[StringType, Max(5000)]
        public ?string $redirectActionData = null,

        // Display mode and UI
        public DisplayMode $displayMode = DisplayMode::SIMPLE,
        public FormLayout $formLayout = FormLayout::Stacked,

        // Button labels
        #[StringType, Max(100)]
        public ?string $submitButtonText = null,

        #[StringType, Max(100)]
        public ?string $nextButtonText = null,

        #[StringType, Max(100)]
        public ?string $previousButtonText = null,

        // Wizard settings
        public bool $allowStepNavigation = true,
        public bool $showProgressBar = true,
        public bool $showStepNumbers = true,

        // Advanced styling
        #[StringType, Max(5000)]
        public ?string $customCss = null,

        #[StringType, Max(2000)]
        public ?string $customJs = null,
    ) {}

    public function getSuccessMessage(): string
    {
        $message = $this->successMessage ?? '';
        $defaultMessage = __('filaforms::public.messages.success.default');

        if ($message === '' || $message === '0') {
            return $defaultMessage;
        }

        $decoded = json_decode($message, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $extractedText = $this->extractTextFromTiptapJson($decoded);

            if (in_array(trim($extractedText), ['', '0'], true)) {
                return $defaultMessage;
            }

            return $extractedText;
        }

        $messageContent = str($message)
            ->pipe(fn (Stringable $str): string => html_entity_decode($str->toString(), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            ->stripTags()
            ->trim()
            ->squish();

        if ($messageContent->isEmpty()) {
            return $defaultMessage;
        }

        $allowedTags = '<b><strong><i><em><u><strike><a><ul><ol><li><h1><h2><h3><p><br><blockquote><code><sub><sup>';

        return str($message)
            ->stripTags($allowedTags)
            ->toString();
    }

    private function extractTextFromTiptapJson(array $json): string
    {
        $texts = [];

        $extractText = function (array $node) use (&$extractText, &$texts): void {
            if (isset($node['text'])) {
                $texts[] = $node['text'];
            }

            if (isset($node['content']) && is_array($node['content'])) {
                foreach ($node['content'] as $child) {
                    if (is_array($child)) {
                        $extractText($child);
                    }
                }
            }
        };

        $extractText($json);

        return implode(' ', $texts);
    }

    public function getFormClosedMessage(): string
    {
        return filled($this->formClosedMessage)
            ? $this->formClosedMessage
            : __('filaforms::public.messages.errors.form_full');
    }

    public function hasSubmissionLimit(): bool
    {
        return ($this->maxSubmissions ?? 0) > 0;
    }

    public function isWizardMode(): bool
    {
        return $this->displayMode === DisplayMode::WIZARD;
    }

    public function isSimpleMode(): bool
    {
        return $this->displayMode === DisplayMode::SIMPLE;
    }

    public function shouldRedirect(): bool
    {
        return $this->postSubmitAction === PostSubmitAction::Redirect->value && filled($this->redirectUrl);
    }

    public function shouldShowMessage(): bool
    {
        return $this->postSubmitAction === PostSubmitAction::ShowMessage->value;
    }

    public function isCustomAction(): bool
    {
        return ! in_array($this->postSubmitAction, array_column(PostSubmitAction::cases(), 'value'), true);
    }

    public function getSubmitButtonText(): string
    {
        return $this->submitButtonText ?? __('filaforms::public.buttons.submit');
    }

    public function getNextButtonText(): string
    {
        return $this->nextButtonText ?? __('filaforms::public.buttons.next');
    }

    public function getPreviousButtonText(): string
    {
        return $this->previousButtonText ?? __('filaforms::public.buttons.previous');
    }

    public static function createDefault(): self
    {
        return new self;
    }
}
