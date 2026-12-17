<?php

declare(strict_types=1);

namespace FilaForms\Core\Enums;

enum FormSectionType: string
{
    case SECTION = 'section';
    case FIELDSET = 'fieldset';
    case HEADLESS = 'headless';
}
