<?php

declare(strict_types=1);

use FilaForms\Core\Data\Casts\RichEditorCast;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Controller;
use Spatie\LaravelData\Data;

arch('all source files use strict types')
    ->expect('FilaForms\Core')
    ->toUseStrictTypes();

arch('no debugging functions in source')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('enums are string backed')
    ->expect('FilaForms\Core\Enums')
    ->toBeStringBackedEnums();

arch('models extend eloquent model')
    ->expect('FilaForms\Core\Models')
    ->toExtend(Model::class);

arch('contracts are interfaces')
    ->expect('FilaForms\Core\Contracts')
    ->toBeInterfaces();

arch('services are final')
    ->expect('FilaForms\Core\Services')
    ->toBeFinal();

arch('data classes extend spatie data')
    ->expect('FilaForms\Core\Data')
    ->toExtend(Data::class)
    ->ignoring(RichEditorCast::class);

arch('commands extend illuminate command')
    ->expect('FilaForms\Core\Commands')
    ->toExtend(Command::class);

arch('no env() calls in source')
    ->expect('env')
    ->not->toBeUsed();

arch()->preset()->php();

arch()->preset()->security()->ignoring('assert');

arch('no print_r or var_export in source')
    ->expect(['print_r', 'var_export'])
    ->not->toBeUsed();

arch('controllers extend base controller')
    ->expect('FilaForms\Core\Http\Controllers')
    ->toExtend(Controller::class);
