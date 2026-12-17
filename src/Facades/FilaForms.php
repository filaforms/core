<?php

declare(strict_types=1);

namespace FilaForms\Core\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \FilaForms\Core\FilaForms
 */
class FilaForms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \FilaForms\Core\FilaForms::class;
    }
}
