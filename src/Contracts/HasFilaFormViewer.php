<?php

declare(strict_types=1);

namespace FilaForms\Core\Contracts;

use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;

interface HasFilaFormViewer extends HasActions, HasSchemas
{
    public function filaFormInfolist(Schema $schema): Schema;
}
